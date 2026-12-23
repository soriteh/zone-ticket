import { Prisma, StockMovementType } from "@prisma/client";
import { prisma } from "../../config/database";

type Tx = Prisma.TransactionClient;

function signedQuantity(type: StockMovementType, quantity: number, owner: "receiverId" | "sellerId") {
  if (type === "SUPPLIER_RECEIPT") return owner === "receiverId" ? quantity : 0;
  if (type === "SELLER_ALLOCATION") return owner === "receiverId" ? -quantity : quantity;
  if (type === "SELLER_RETURN") return owner === "receiverId" ? quantity : -quantity;
  if (type === "SALE") return owner === "sellerId" ? -quantity : 0;
  return 0;
}

async function balance(
  tx: Tx,
  owner: "receiverId" | "sellerId",
  ownerId: string,
  planId: string
) {
  const movements = await tx.stockMovement.findMany({
    where: { [owner]: ownerId, planId },
    select: { type: true, quantity: true }
  });
  return movements.reduce((total, movement) =>
    total + signedQuantity(movement.type, movement.quantity, owner), 0);
}

export async function getStockSnapshot(owner: "receiverId" | "sellerId", ownerId: string) {
  const movements = await prisma.stockMovement.findMany({
    where: { [owner]: ownerId },
    select: { planId: true, type: true, quantity: true }
  });
  const totals = new Map<string, number>();
  for (const movement of movements) {
    totals.set(
      movement.planId,
      (totals.get(movement.planId) ?? 0) + signedQuantity(movement.type, movement.quantity, owner)
    );
  }
  return [...totals.entries()].map(([planId, quantity]) => ({ planId, quantity }));
}

/**
 * Validate a pending allocation atomically. The receiver's balance is checked
 * inside the same transaction that writes the immutable stock movements.
 */
export async function validateAllocation(allocationId: string, actor: { id: string; role: string }) {
  return prisma.$transaction(async (tx) => {
    const allocation = await tx.allocation.findUnique({
      where: { id: allocationId },
      include: { lines: true }
    });
    if (!allocation || allocation.status !== "PENDING") {
      throw new Error("ALLOCATION_NOT_PENDING");
    }
    if (actor.role !== "SUPER_ADMIN" && allocation.receiverId !== actor.id) {
      throw new Error("FORBIDDEN_ALLOCATION");
    }

    for (const line of allocation.lines) {
      if (!Number.isInteger(line.quantity) || line.quantity <= 0) {
        throw new Error("INVALID_QUANTITY");
      }
      const available = await balance(tx, "receiverId", allocation.receiverId, line.planId);
      if (available < line.quantity) {
        throw new Error("INSUFFICIENT_RECEIVER_STOCK");
      }
    }

    const changed = await tx.allocation.updateMany({
      where: { id: allocation.id, status: "PENDING" },
      data: { status: "VALIDATED", validatedAt: new Date() }
    });
    if (changed.count !== 1) throw new Error("ALLOCATION_ALREADY_PROCESSED");

    await tx.stockMovement.createMany({
      data: allocation.lines.flatMap((line) => [
        {
          type: "SELLER_ALLOCATION" as const,
          planId: line.planId,
          quantity: line.quantity,
          receiverId: allocation.receiverId,
          sellerId: allocation.sellerId,
          allocationId: allocation.id
        }
      ])
    });

    return tx.allocation.findUnique({
      where: { id: allocation.id },
      include: { lines: true }
    });
  }, { isolationLevel: Prisma.TransactionIsolationLevel.Serializable });
}

/**
 * Validate a sale atomically and deduct the seller's physical ticket stock.
 * A sale is recorded as a movement; no ticket code is generated or changed.
 */
export async function validateSale(saleId: string, actor: { id: string; role: string }) {
  return prisma.$transaction(async (tx) => {
    const sale = await tx.sale.findUnique({ where: { id: saleId }, include: { lines: true } });
    if (!sale || sale.status !== "PENDING") throw new Error("SALE_NOT_PENDING");
    if (actor.role !== "SUPER_ADMIN" && sale.sellerId !== actor.id) throw new Error("FORBIDDEN_SALE");

    for (const line of sale.lines) {
      if (!Number.isInteger(line.quantity) || line.quantity <= 0) throw new Error("INVALID_QUANTITY");
      const available = await balance(tx, "sellerId", sale.sellerId, line.planId);
      if (available < line.quantity) throw new Error("INSUFFICIENT_SELLER_STOCK");
    }

    const changed = await tx.sale.updateMany({
      where: { id: sale.id, status: "PENDING" },
      data: { status: "VALIDATED", validatedAt: new Date() }
    });
    if (changed.count !== 1) throw new Error("SALE_ALREADY_PROCESSED");

    await tx.stockMovement.createMany({
      data: sale.lines.map((line) => ({
        type: "SALE" as const,
        planId: line.planId,
        quantity: line.quantity,
        sellerId: sale.sellerId,
        saleId: sale.id
      }))
    });

    return tx.sale.findUnique({ where: { id: sale.id }, include: { lines: true } });
  }, { isolationLevel: Prisma.TransactionIsolationLevel.Serializable });
}