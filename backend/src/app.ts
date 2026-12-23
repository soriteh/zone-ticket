import express from "express";
import cors from "cors";
import helmet from "helmet";
import { env } from "./config/env";
import { authRouter } from "./modules/auth/auth.routes";
import { usersRouter } from "./modules/users/users.routes";
import { stockRouter } from "./modules/distribution/stock.routes";
import { commissionRouter } from "./modules/commissions/commission.routes";
import { receiptRouter } from "./modules/receipts/receipt.routes";
import { paymentRouter } from "./modules/payments/payment.routes";

export const app = express();

app.disable("x-powered-by");
app.use(helmet());
app.use(cors({ origin: env.CORS_ORIGIN.split(",").map((value) => value.trim()) }));
app.use(express.json({ limit: "1mb" }));

app.get("/api/health", (_req, res) => {
  res.status(200).json({
    success: true,
    service: "zone-ticket-api",
    status: "healthy",
    timestamp: new Date().toISOString()
  });
});

app.use("/api/auth", authRouter);
app.use("/api/users", usersRouter);
app.use("/api/stock", stockRouter);
app.use("/api/commissions", commissionRouter);
app.use("/api/receipts", receiptRouter);
app.use("/api/payments", paymentRouter);

app.use((_req, res) => {
  res.status(404).json({ success: false, message: "Ressource introuvable." });
});

app.use((error: unknown, _req: express.Request, res: express.Response, _next: express.NextFunction) => {
  if (error && typeof error === "object" && "code" in error && error.code === "P2002") {
    res.status(409).json({ success: false, message: "Cette valeur existe déjà." });
    return;
  }
  console.error(error);
  res.status(500).json({ success: false, message: "Une erreur interne est survenue." });
});