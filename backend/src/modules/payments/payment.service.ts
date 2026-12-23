import { Prisma } from "@prisma/client";
import { prisma } from "../../config/database";
import { calculateCommission } from "../commissions/commission.service";

type AllocationInput = { saleId: string; amount: number };

export async function createPayment(input: { reference: string; sellerId: string; receiverId: string; amount: number; allocations: AllocationInput[] }, actor: { id: string; role: string }) {
  if (actor.role !== "SUPER_ADMIN" && actor.id !== input.sellerId) throw new Error("FORBIDDEN_PAYMENT");
  if (!(input.amount > 0) || !input.allocations.length || input.allocations.some(x => !(x.amount > 0))) throw new Error("INVALID_PAYMENT");
  const seller = await prisma.user.findFirst({ where: { id: input.sellerId, role: "SELLER", active: true, receiverId: input.receiverId } });
  if (!seller) throw new Error("SELLER_RECEIVER_MISMATCH");
  const sum = input.allocations.reduce((v, x) => v + x.amount, 0);
  if (Math.abs(sum - input.amount) > 0.005) throw new Error("PAYMENT_ALLOCATION_TOTAL_MISMATCH");
  return prisma.payment.create({ data: { reference: input.reference, sellerId: input.sellerId, receiverId: input.receiverId, amount: new Prisma.Decimal(input.amount) } });
}

export async function validatePayment(id: string, allocations: AllocationInput[], actor: { id: string; role: string }) {
  return prisma.$transaction(async tx => {
    const payment = await tx.payment.findUnique({ where: { id }, include: { seller: true } });
    if (!payment || payment.status !== "PENDING") throw new Error("PAYMENT_NOT_PENDING");
    if (actor.role !== "SUPER_ADMIN" && actor.id !== payment.receiverId) throw new Error("FORBIDDEN_PAYMENT");
    if (!allocations.length || Math.abs(allocations.reduce((v,x)=>v+x.amount,0) - Number(payment.amount)) > 0.005) throw new Error("PAYMENT_ALLOCATION_TOTAL_MISMATCH");
    if (new Set(allocations.map(x => x.saleId)).size !== allocations.length) throw new Error("DUPLICATE_PAYMENT_SALE");
    for (const item of allocations) {
      const sale = await tx.sale.findUnique({ where: { id: item.saleId }, include: { payments: true } });
      if (!sale || sale.status !== "VALIDATED" || sale.sellerId !== payment.sellerId || !(item.amount > 0)) throw new Error("INVALID_PAYMENT_SALE");
      const value = await tx.saleLine.findMany({ where: { saleId: sale.id } });
      const gross = value.reduce((sum,line)=>sum.add(line.unitSalePrice.mul(line.quantity)), new Prisma.Decimal(0));
      const alreadyPaid = sale.payments.reduce((sum,p)=>sum.add(p.amount),new Prisma.Decimal(0));
      if (alreadyPaid.add(item.amount).greaterThan(gross)) throw new Error("SALE_OVERPAID");
    }
    const changed = await tx.payment.updateMany({ where: { id, status: "PENDING" }, data: { status: "VALIDATED", validatedAt: new Date() } });
    if (changed.count !== 1) throw new Error("PAYMENT_ALREADY_PROCESSED");
    await tx.paymentAllocation.createMany({ data: allocations.map(x => ({ paymentId: id, saleId: x.saleId, amount: new Prisma.Decimal(x.amount) })) });
    const rule = await tx.commissionRule.findFirst({ where: { beneficiaryRole: "RECEIVER", active: true }, orderBy: { createdAt: "desc" } });
    if (rule) {
      const commissionAmount = calculateCommission(payment.amount, rule.percentage);
      await tx.commissionEntry.create({ data: { beneficiaryId: payment.receiverId, beneficiaryRole: "RECEIVER", sourceType: "PAYMENT", sourceId: payment.id, baseAmount: payment.amount, percentage: rule.percentage, commissionAmount } });
    }
    return tx.payment.findUnique({ where: { id }, include: { allocations: true } });
  }, { isolationLevel: Prisma.TransactionIsolationLevel.Serializable });
}
