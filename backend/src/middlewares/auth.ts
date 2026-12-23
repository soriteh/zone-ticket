import type { NextFunction, Request, Response } from "express";
import jwt from "jsonwebtoken";
import { env } from "../config/env";
import { prisma } from "../config/database";

export type AuthUser = {
  id: string;
  email: string;
  role: "SUPER_ADMIN" | "RECEIVER" | "SELLER";
  receiverId: string | null;
};

declare global {
  namespace Express {
    interface Request {
      authUser?: AuthUser;
    }
  }
}

type TokenPayload = { sub: string };

export async function requireAuth(req: Request, res: Response, next: NextFunction) {
  const header = req.headers.authorization;
  if (!header?.startsWith("Bearer ")) {
    res.status(401).json({ success: false, message: "Authentification requise." });
    return;
  }

  try {
    const token = header.slice(7);
    const payload = jwt.verify(token, env.JWT_SECRET) as TokenPayload;
    if (!payload.sub) throw new Error("Invalid token subject");

    const user = await prisma.user.findUnique({
      where: { id: payload.sub },
      select: { id: true, email: true, role: true, receiverId: true, active: true }
    });

    if (!user?.active) {
      res.status(401).json({ success: false, message: "Compte inactif ou introuvable." });
      return;
    }

    req.authUser = {
      id: user.id,
      email: user.email,
      role: user.role,
      receiverId: user.receiverId
    };
    next();
  } catch {
    res.status(401).json({ success: false, message: "Session invalide ou expirée." });
  }
}

export function allowRoles(...roles: AuthUser["role"][]) {
  return (req: Request, res: Response, next: NextFunction) => {
    if (!req.authUser) {
      res.status(401).json({ success: false, message: "Authentification requise." });
      return;
    }
    if (!roles.includes(req.authUser.role)) {
      res.status(403).json({ success: false, message: "Accès non autorisé." });
      return;
    }
    next();
  };
}