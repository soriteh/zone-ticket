import { Router } from "express";
import { z } from "zod";
import { allowRoles, requireAuth } from "../../middlewares/auth";
import { getStockSnapshot, validateAllocation, validateSale } from "./stock.service";

export const stockRouter = Router();
stockRouter.use(requireAuth);

stockRouter.get("/me", async (req, res, next) => {
  try {
    if (req.authUser!.role === "SUPER_ADMIN") {
      res.status(400).json({ success: false, message: "Précisez un compte receveur ou vendeur via le module d'administration." });
      return;
    }
    const owner = req.authUser!.role === "RECEIVER" ? "receiverId" : "sellerId";
    const data = await getStockSnapshot(owner, req.authUser!.id);
    res.json({ success: true, data });
  } catch (error) { next(error); }
});

const idSchema = z.object({ id: z.string().cuid() });

stockRouter.post("/allocations/:id/validate", allowRoles("RECEIVER", "SUPER_ADMIN"), async (req, res, next) => {
  try {
    const parsed = idSchema.safeParse(req.params);
    if (!parsed.success) {
      res.status(400).json({ success: false, message: "Identifiant invalide." });
      return;
    }
    const allocation = await validateAllocation(parsed.data.id);
    res.json({ success: true, data: allocation });
  } catch (error) {
    const message = error instanceof Error ? error.message : "";
    const status = message === "INSUFFICIENT_RECEIVER_STOCK" ? 409 :
      message.includes("PENDING") || message.includes("PROCESSED") ? 409 : 400;
    res.status(status).json({ success: false, message: "Validation de l'attribution impossible.", code: message });
  }
});

stockRouter.post("/sales/:id/validate", allowRoles("SELLER", "SUPER_ADMIN"), async (req, res, next) => {
  try {
    const parsed = idSchema.safeParse(req.params);
    if (!parsed.success) {
      res.status(400).json({ success: false, message: "Identifiant invalide." });
      return;
    }
    const sale = await validateSale(parsed.data.id);
    if (req.authUser!.role === "SELLER" && sale?.sellerId !== req.authUser!.id) {
      res.status(403).json({ success: false, message: "Cette vente ne vous appartient pas." });
      return;
    }
    res.json({ success: true, data: sale });
  } catch (error) {
    const message = error instanceof Error ? error.message : "";
    const status = message === "INSUFFICIENT_SELLER_STOCK" ? 409 :
      message.includes("PENDING") || message.includes("PROCESSED") ? 409 : 400;
    res.status(status).json({ success: false, message: "Validation de la vente impossible.", code: message });
  }
});