import { Router } from "express";
import { z } from "zod";
import { allowRoles, requireAuth } from "../../middlewares/auth";
import { createReceipt, validateReceipt } from "./receipt.service";

export const receiptRouter = Router();
receiptRouter.use(requireAuth);
const schema = z.object({ reference: z.string().trim().min(2).max(80), supplierId: z.string().cuid(), receiverId: z.string().cuid(), lines: z.array(z.object({ planId: z.string().cuid(), quantity: z.number().int().positive(), unitPrice: z.number().nonnegative() })).min(1) });
receiptRouter.post("/", allowRoles("RECEIVER", "SUPER_ADMIN"), async (req, res) => {
  const parsed = schema.safeParse(req.body);
  if (!parsed.success) { res.status(400).json({ success: false, message: "Données de réception invalides.", errors: parsed.error.flatten() }); return; }
  try { const data = await createReceipt(parsed.data, req.authUser!); res.status(201).json({ success: true, data }); }
  catch (e) { const code = e instanceof Error ? e.message : "ERROR"; res.status(code.startsWith("FORBIDDEN") ? 403 : 400).json({ success: false, code, message: "Création de réception impossible." }); }
});
receiptRouter.post("/:id/validate", allowRoles("RECEIVER", "SUPER_ADMIN"), async (req, res) => {
  const parsed = z.object({ id: z.string().cuid() }).safeParse(req.params);
  if (!parsed.success) { res.status(400).json({ success: false, message: "Identifiant invalide." }); return; }
  try { res.json({ success: true, data: await validateReceipt(parsed.data.id, req.authUser!) }); }
  catch (e) { const code = e instanceof Error ? e.message : "ERROR"; res.status(code.startsWith("FORBIDDEN") ? 403 : 409).json({ success: false, code, message: "Validation de réception impossible." }); }
});
