import { Prisma, UserRole } from "@prisma/client";
import { prisma } from "../../config/database";

/**
 * Commission seller: based on validated sales, regardless of remittance.
 * Commission receiver: based only on validated remittance allocations.
 * This module exposes pure calculation helpers; persistence and settlement
 * workflows are intentionally separated from source transaction validation.
 */
export function calculateCommission(baseAmount: Prisma.Decimal.Value, percentage: Prisma.Decimal.Value) {
  const base = new Prisma.Decimal(baseAmount);
  const rate = new Prisma.Decimal(percentage);
  if (base.isNegative() || rate.isNegative() || rate.greaterThan(100)) {
    throw new Error("INVALID_COMMISSION_INPUT");
  }
  return base.mul(rate).div(100).toDecimalPlaces(2, Prisma.Decimal.ROUND_HALF_UP);
}

export async function getCommissionSummary(beneficiaryId: string, beneficiaryRole: UserRole) {
  const entries = await prisma.commissionEntry.findMany({
    where: { beneficiaryId, beneficiaryRole },
    orderBy: { createdAt: "desc" }
  });
  const total = entries.reduce(
    (sum, entry) => sum.add(entry.commissionAmount),
    new Prisma.Decimal(0)
  );
  return { entries, total };
}