import { Schema, model, models, Types } from "mongoose";

export interface IPayment {
  customer_id: Types.ObjectId;
  store_id: Types.ObjectId;
  method: string;
  status: string;
  amount: number;
  webhook_payload?: Record<string, unknown> | null;
  created_at: Date;
}

const PaymentSchema = new Schema<IPayment>(
  {
    customer_id: { type: Schema.Types.ObjectId, ref: "Customer", required: true },
    store_id: { type: Schema.Types.ObjectId, ref: "Store", required: true },
    method: { type: String, required: true },
    status: { type: String, required: true },
    amount: { type: Number, required: true },
    webhook_payload: { type: Schema.Types.Mixed, default: null },
    created_at: { type: Date, default: Date.now },
  },
  { timestamps: true }
);

const Payment = models.Payment || model<IPayment>("Payment", PaymentSchema);
export default Payment;
