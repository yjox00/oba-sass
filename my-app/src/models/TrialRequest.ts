import { Schema, model, models, Types } from "mongoose";

export interface ITrialRequest {
  store: Types.ObjectId;
  store_id: string;
  store_domain: string;
  name: string;
  email: string;
  plan_requested: string;
  whatsapp?: string;
  device?: string;
  notes?: string;
  ip_address?: string;
  site_url?: string;
  order_id?: string;
  locale?: string;
  user_agent?: string;
  status: "pending" | "assigned" | "archived";
  assigned_trial_id?: string;
  createdAt: Date;
  updatedAt: Date;
}

const TrialRequestSchema = new Schema<ITrialRequest>(
  {
    store: { type: Schema.Types.ObjectId, ref: "Store", required: true },
    store_id: { type: String, required: true },
    store_domain: { type: String, required: true },
    name: { type: String, required: true },
    email: { type: String, required: true },
    plan_requested: { type: String, required: true },
    whatsapp: { type: String, default: "" },
    device: { type: String, default: "" },
    notes: { type: String, default: "" },
    ip_address: { type: String, default: "" },
    site_url: { type: String, default: "" },
    order_id: { type: String, default: "" },
    locale: { type: String, default: "" },
    user_agent: { type: String, default: "" },
    status: {
      type: String,
      enum: ["pending", "assigned", "archived"],
      default: "pending",
    },
    assigned_trial_id: { type: String, default: "" },
  },
  { timestamps: true }
);

TrialRequestSchema.index({ store_id: 1, createdAt: -1 });
TrialRequestSchema.index({ status: 1 });

const TrialRequest = models.TrialRequest || model<ITrialRequest>("TrialRequest", TrialRequestSchema);
export default TrialRequest;
