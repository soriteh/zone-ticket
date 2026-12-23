import express from "express";
import cors from "cors";
import helmet from "helmet";
import { env } from "./config/env";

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

app.use((_req, res) => {
  res.status(404).json({ success: false, message: "Ressource introuvable." });
});

app.use((error: unknown, _req: express.Request, res: express.Response, _next: express.NextFunction) => {
  console.error(error);
  res.status(500).json({ success: false, message: "Une erreur interne est survenue." });
});