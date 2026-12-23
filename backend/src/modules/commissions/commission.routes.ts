import { Router } from "express";
import { requireAuth } from "../../middlewares/auth";
import { getCommissionSummary } from "./commission.service";

export const commissionRouter = Router();
commissionRouter.use(requireAuth);

commissionRouter.get("/me", async (req, res, next) => {
  try {
    const summary = await getCommissionSummary(req.authUser!.id, req.authUser!.role);
    res.json({ success: true, data: summary });
  } catch (error) { next(error); }
});