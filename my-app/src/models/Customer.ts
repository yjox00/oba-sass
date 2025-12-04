import { Schema, model, models, Types } from "mongoose";

export interface ICustomer {
  name: string;
  email: string;
  password_hash: string;
  role?: string; // 'admin' or 'customer'
  store_id: Types.ObjectId;
  ip_address?: string;
  subscriptions: Types.ObjectId[];
  created_at: Date;
}

const CustomerSchema = new Schema<ICustomer>(
  {
    name: { type: String, required: true },
    email: { type: String, required: true, unique: true },
    password_hash: { type: String, required: true },
    role: { type: String, enum: ['admin', 'customer'], default: 'customer' },
    store_id: { type: Schema.Types.ObjectId, ref: "Store", required: true },
    subscriptions: {
      type: [Schema.Types.ObjectId],
      ref: "Subscription",
      default: [],
    },
    ip_address: { type: String, default: "" },
    created_at: { type: Date, default: Date.now },
  },
  { timestamps: true }
);

const Customer = models.Customer || model<ICustomer>("Customer", CustomerSchema);
export default Customer;
