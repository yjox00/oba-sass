import mongoose, { Schema } from "mongoose";

export type TrialStatus = "available" | "active" | "expired";

export interface TrialDocument extends mongoose.Document {
  trial_id: string;
  link: string;
  host: string;
  duration_hours: number;
  status: TrialStatus;
  username: string;
  password: string;
  contact: string;
  whatsapp: string;
  assigned_to?: string;
  expires_at: Date | null;
  activated_at?: Date | null;
  createdAt: Date;
  updatedAt: Date;
}

const TrialSchema = new Schema<TrialDocument>(
  {
    trial_id: { type: String, required: true, unique: true, index: true },
    link: { type: String, required: true },
    host: { type: String, required: true },
    duration_hours: { type: Number, required: true },
    status: {
      type: String,
      enum: ["available", "active", "expired"],
      default: "available",
    },
    username: { type: String, required: true },
    password: { type: String, required: true },
    contact: { type: String, default: "unassigned@sassai.tv" },
    whatsapp: { type: String, default: "" },
    assigned_to: { type: String, default: "" },
    expires_at: { type: Date, default: null },
    activated_at: { type: Date, default: null },
  },
  {
    timestamps: true,
  }
);

const Trial =
  (mongoose.models.Trial as mongoose.Model<TrialDocument>) ||
  mongoose.model<TrialDocument>("Trial", TrialSchema);

export default Trial;
