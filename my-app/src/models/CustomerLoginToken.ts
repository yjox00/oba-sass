import { Schema, model, models, Types } from "mongoose";

export interface ICustomerLoginToken {
  customer: Types.ObjectId;
  token: string;
  expires_at: Date;
  created_at: Date;
  consumed_at?: Date | null;
}

const CustomerLoginTokenSchema = new Schema<ICustomerLoginToken>(
  {
    customer: { type: Schema.Types.ObjectId, ref: "Customer", required: true },
    token: { type: String, required: true, unique: true, index: true },
    expires_at: { type: Date, required: true },
    consumed_at: { type: Date, default: null },
    created_at: { type: Date, default: Date.now },
  },
  { timestamps: true },
);

CustomerLoginTokenSchema.index({ expires_at: 1 }, { expireAfterSeconds: 0 });

const CustomerLoginToken =
  models.CustomerLoginToken || model<ICustomerLoginToken>("CustomerLoginToken", CustomerLoginTokenSchema);

export default CustomerLoginToken;
