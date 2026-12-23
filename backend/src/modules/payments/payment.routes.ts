import { Router } from "express";
import { z } from "zod";
import { allowRoles, requireAuth } from "../../middlewares/auth";
import { createPayment, validatePayment } from "./payment.service";

export const paymentRouter = Router();
paymentRouter.use(requireAuth);
const body = z.object({ reference: z.string().trim().min(2).max(80), sellerId: z.string().cuid(), receiverId: z.string().cuid(), amount: z.number().positive(), allocations: z.array(z.object({ saleId: z.string().cuid(), amount: z.number().positive() })).min(1) });
paymentRouter.post("/", allowRoles("SELLER", "SUPER_ADMIN"), async (req,res) => {
 const parsed=body.safeParse(req.body); if(!parsed.success){res.status(400).json({success:false,message:"Versement invalide.",errors:parsed.error.flatten()});return;}
 try{const data=await createPayment(parsed.data,req.authUser!);res.status(201).json({success:true,data});}catch(e){const code=e instanceof Error?e.message:"ERROR";res.status(code.startsWith("FORBIDDEN")?403:400).json({success:false,code,message:"Création du versement impossible."});}
});
paymentRouter.post("/:id/validate",allowRoles("RECEIVER","SUPER_ADMIN"),async(req,res)=>{
 const params=z.object({id:z.string().cuid()}).safeParse(req.params);
 const parsed=z.object({allocations:z.array(z.object({saleId:z.string().cuid(),amount:z.number().positive()})).min(1)}).safeParse(req.body);
 if(!params.success||!parsed.success){res.status(400).json({success:false,message:"Données invalides."});return;}
 try{res.json({success:true,data:await validatePayment(params.data.id,parsed.data.allocations,req.authUser!)});}catch(e){const code=e instanceof Error?e.message:"ERROR";res.status(code.startsWith("FORBIDDEN")?403:409).json({success:false,code,message:"Validation du versement impossible."});}
});
