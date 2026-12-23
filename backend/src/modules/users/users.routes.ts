import { Router } from "express";
import { z } from "zod";
import bcrypt from "bcryptjs";
import { prisma } from "../../config/database";
import { allowRoles, requireAuth } from "../../middlewares/auth";

export const usersRouter = Router();

const createUserSchema = z.object({
  fullName: z.string().trim().min(2).max(120),
  email: z.string().trim().email().max(254),
  password: z.string().min(12).max(200),
  role: z.enum(["RECEIVER", "SELLER"]),
  receiverId: z.string().cuid().optional()
}).superRefine((value, ctx) => {
  if (value.role === "SELLER" && !value.receiverId) {
    ctx.addIssue({ code: "custom", path: ["receiverId"], message: "Un vendeur doit être rattaché à un receveur." });
  }
  if (value.role === "RECEIVER" && value.receiverId) {
    ctx.addIssue({ code: "custom", path: ["receiverId"], message: "Un receveur ne peut pas être rattaché à un autre receveur." });
  }
});

usersRouter.use(requireAuth, allowRoles("SUPER_ADMIN"));

usersRouter.get("/", async (_req, res, next) => {
  try {
    const users = await prisma.user.findMany({
      select: { id: true, fullName: true, email: true, role: true, active: true, receiverId: true, createdAt: true },
      orderBy: { createdAt: "desc" }
    });
    res.json({ success: true, data: users });
  } catch (error) {
    next(error);
  }
});

usersRouter.post("/", async (req, res, next) => {
  try {
    const parsed = createUserSchema.safeParse(req.body);
    if (!parsed.success) {
      res.status(400).json({ success: false, message: "Données invalides.", errors: parsed.error.flatten() });
      return;
    }
    const input = parsed.data;
    if (input.role === "SELLER") {
      const receiver = await prisma.user.findFirst({
        where: { id: input.receiverId, role: "RECEIVER", active: true },
        select: { id: true }
      });
      if (!receiver) {
        res.status(400).json({ success: false, message: "Receveur actif introuvable." });
        return;
      }
    }

    const passwordHash = await bcrypt.hash(input.password, 12);
    const user = await prisma.user.create({
      data: {
        fullName: input.fullName,
        email: input.email.toLowerCase(),
        passwordHash,
        role: input.role,
        receiverId: input.role === "SELLER" ? input.receiverId : null
      },
      select: { id: true, fullName: true, email: true, role: true, active: true, receiverId: true, createdAt: true }
    });
    res.status(201).json({ success: true, data: user });
  } catch (error) {
    next(error);
  }
});