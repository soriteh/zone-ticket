import { Prisma } from "@prisma/client";
import { prisma } from "../../config/database";

export async function createReceipt(input: { reference: string; supplierId: string; receiverId: string; lines: { planId: string; quantity: number; unitPrice: number }[] }, actor: { id: string; role: string }) {
  if (actor.role !== "SUPER_ADMIN" && actor.id !== input.receiverId) throw new Error("FORBIDDEN_RECEIPT");
  if (!input.lines.length || input.lines.some(x => !Number.isInteger(x.quantity) || x.quantity <= 0 || x.unitPrice < 0)) throw new Error("INVALID_RECEIPT_LINES");
  const receiver = await prisma.user.findFirst({ where: { id: input.receiverId, role: "RECEIVER", active: true } });
  const supplier = await prisma.supplier.findFirst({ where: { id: input.supplierId, active: true } });
  if (!receiver) throw new Error("RECEIVER_NOT_FOUND");
  if (!supplier) throw new Error("SUPPLIER_NOT_FOUND");
  const plans = await prisma.plan.findMany({ where: { id: { in: input.lines.map(x => x.planId) }, active: true }, select: { id: true } });
  if (plans.length !== input.lines.length) throw new Error("PLAN_NOT_FOUND_OR_DUPLICATE");
  return prisma.receipt.create({ data: { reference: input.reference, supplierId: input.supplierId, receiverId: input.receiverId, lines: { create: input.lines.map(x => ({ planId: x.planId, quantity: x.quantity, unitPrice: new Prisma.Decimal(x.unitPrice) })) } }, include: { lines: true, supplier: true } });
}

export async function validateReceipt(id: string, actor: { id: string; role: string }) {
  return prisma.$transaction(async tx => {
    const receipt = await tx.receipt.findUnique({ where: { id }, include: { lines: true } });
    if (!receipt || receipt.status !== "PENDING") throw new Error("RECEIPT_NOT_PENDING");
    if (actor.role !== "SUPER_ADMIN" && actor.id !== receipt.receiverId) throw new Error("FORBIDDEN_RECEIPT");
    const changed = await tx.receipt.updateMany({ where: { id, status: "PENDING" }, data: { status: "VALIDATED", validatedAt: new Date() } });
    if (changed.count !== 1) throw new Error("RECEIPT_ALREADY_PROCESSED");
    await tx.stockMovement.createMany({ data: receipt.lines.map(line => ({ type: "SUPPLIER_RECEIPT", planId: line.planId, quantity: line.quantity, receiverId: receipt.receiverId, receiptId: receipt.id })) });
    return tx.receipt.findUnique({ where: { id }, include: { lines: true, supplier: true } });
  }, { isolationLevel: Prisma.TransactionIsolationLevel.Serializable });
}
