import { Router } from "express";
import { z } from "zod";
import bcrypt from "bcryptjs";
import jwt from "jsonwebtoken";
import { prisma } from "../../config/database";
import { env } from "../../config/env";
import { requireAuth } from "../../middlewares/auth";

export const authRouter = Router();

const loginSchema = z.object({
  email: z.string().trim().email().max(254),
  password: z.string().min(1).max(200)
});

authRouter.post("/login", async (req, res, next) => {
  try {
    const parsed = loginSchema.safeParse(req.body);
    if (!parsed.success) {
      res.status(400).json({ success: false, message: "Identifiants invalides." });
      return;
    }

    const email = parsed.data.email.toLowerCase();
    const user = await prisma.user.findUnique({ where: { email } });

    // Keep the same response for unknown users and wrong passwords.
    const passwordMatches = user
      ? await bcrypt.compare(parsed.data.password, user.passwordHash)
      : await bcrypt.compare(parsed.data.password, "$2a$12$C6UzMDM.H6dfI/f/IKcEe.5u7Y8j5j5j5j5j5j5j5j5j5j5j5j5j5");

    if (!user || !user.active || !passwordMatches) {
      res.status(401).json({ success: false, message: "Adresse e-mail ou mot de passe incorrect." });
      return;
    }

    const token = jwt.sign({}, env.JWT_SECRET, {
      subject: user.id,
      expiresIn: env.JWT_EXPIRES_IN as jwt.SignOptions["expiresIn"]
    });

    res.status(200).json({
      success: true,
      data: {
        accessToken: token,
        tokenType: "Bearer",
        expiresIn: env.JWT_EXPIRES_IN,
        user: {
          id: user.id,
          fullName: user.fullName,
          email: user.email,
          role: user.role,
          receiverId: user.receiverId
        }
      }
    });
  } catch (error) {
    next(error);
  }
});

authRouter.get("/me", requireAuth, async (req, res) => {
  const user = await prisma.user.findUnique({
    where: { id: req.authUser!.id },
    select: { id: true, fullName: true, email: true, role: true, receiverId: true, createdAt: true }
  });
  res.json({ success: true, data: user });
});