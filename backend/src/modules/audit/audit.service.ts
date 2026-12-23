import type { Prisma } from "@prisma/client";
import { prisma } from "../../config/database";

export async function recordAudit(input: {
  actorId?: string;
  action: string;
  entityType: string;
  entityId: string;
  beforeData?: Prisma.InputJsonValue;
  afterData?: Prisma.InputJsonValue;
  ipAddress?: string;
}) {
  return prisma.auditEvent.create({
    data: {
      actorId: input.actorId,
      action: input.action,
      entityType: input.entityType,
      entityId: input.entityId,
      beforeData: input.beforeData,
      afterData: input.afterData,
      ipAddress: input.ipAddress
    }
  });
}