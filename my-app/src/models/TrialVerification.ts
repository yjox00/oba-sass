import { Schema, Types, model, models } from "mongoose";

export interface ITrialVerification {
  store: Types.ObjectId;
  store_id: string;
  email: string;
  email_display?: string;
  code_hash: string;
  expires_at: Date;
  verified_at?: Date | null;
  used_at?: Date | null;
  ticket_hash?: string;
  createdAt: Date;
  updatedAt: Date;
}

const TrialVerificationSchema = new Schema<ITrialVerification>(
  {
    store: { type: Schema.Types.ObjectId, ref: "Store", required: true },
    store_id: { type: String, required: true },
    email: { type: String, required: true },
    email_display: { type: String, default: "" },
    code_hash: { type: String, required: true },
    expires_at: { type: Date, required: true },
    verified_at: { type: Date, default: null },
    used_at: { type: Date, default: null },
    ticket_hash: { type: String, default: "" },
  },
  { timestamps: true },
);

TrialVerificationSchema.index({ expires_at: 1 }, { expireAfterSeconds: 0 });
TrialVerificationSchema.index({ store_id: 1, email: 1 });

const TrialVerification =
  models.TrialVerification || model<ITrialVerification>("TrialVerification", TrialVerificationSchema);

export default TrialVerification;
