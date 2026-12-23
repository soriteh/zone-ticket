import "dotenv/config";
import bcrypt from "bcryptjs";
import { z } from "zod";
import { prisma } from "../config/database";

const inputSchema = z.object({
  BOOTSTRAP_ADMIN_NAME: z.string().trim().min(2).max(120),
  BOOTSTRAP_ADMIN_EMAIL: z.string().trim().email().max(254),
  BOOTSTRAP_ADMIN_PASSWORD: z.string().min(14).max(200)
});

async function main() {
  const parsed = inputSchema.safeParse(process.env);
  if (!parsed.success) {
    throw new Error("Renseignez BOOTSTRAP_ADMIN_NAME, BOOTSTRAP_ADMIN_EMAIL et un mot de passe de 14 caractères minimum dans l'environnement.");
  }

  const existingAdmin = await prisma.user.findFirst({ where: { role: "SUPER_ADMIN" }, select: { id: true } });
  if (existingAdmin) {
    throw new Error("Un Super Administrateur existe déjà. Création initiale refusée.");
  }

  const email = parsed.data.BOOTSTRAP_ADMIN_EMAIL.toLowerCase();
  const existingEmail = await prisma.user.findUnique({ where: { email }, select: { id: true } });
  if (existingEmail) throw new Error("Cette adresse e-mail est déjà utilisée.");

  const passwordHash = await bcrypt.hash(parsed.data.BOOTSTRAP_ADMIN_PASSWORD, 12);
  const admin = await prisma.user.create({
    data: {
      fullName: parsed.data.BOOTSTRAP_ADMIN_NAME,
      email,
      passwordHash,
      role: "SUPER_ADMIN",
      active: true
    },
    select: { id: true, fullName: true, email: true, role: true }
  });

  console.log("Super Administrateur créé :", admin.email);
}

main()
  .catch((error) => {
    console.error(error instanceof Error ? error.message : "Échec de création du Super Administrateur.");
    process.exitCode = 1;
  })
  .finally(async () => {
    await prisma.$disconnect();
  });
