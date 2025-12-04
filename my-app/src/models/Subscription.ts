import { Schema, model, models, Types } from "mongoose";

export interface ISubscription {
  customer: Types.ObjectId;
  store?: Types.ObjectId;
  invoice: Types.ObjectId;
  panel?: Types.ObjectId;

  // Subscription details
  type: "mag" | "m3u" | "xtream";
  status: "pending" | "active" | "expired" | "cancelled";
  plan_name?: string;
  plan_slug?: string;
  plan_cycle?: string;

  // M3U credentials
  m3u_url?: string;

  // Xtream credentials
  xtream_host?: string;
  xtream_username?: string;
  xtream_password?: string;

  // MAG credentials
  mag_mac?: string;
  mag_portal_url?: string;

  // Panel information
  panel_user_id?: string;
  package_id: string;
  package_name?: string;
  device_number?: number; // Which device this is (1, 2, etc.) for multi-connection plans

  // Subscription duration
  activated_at?: Date;
  expires_at: Date;

  // Manual provisioning  
  is_manual: boolean;
  manual_notes?: string;

  created_at: Date;
}

const SubscriptionSchema = new Schema<ISubscription>(
  {
    customer: { type: Schema.Types.ObjectId, ref: "Customer", required: true },
    store: { type: Schema.Types.ObjectId, ref: "Store" },
    invoice: { type: Schema.Types.ObjectId, ref: "Invoice", required: true },
    panel: { type: Schema.Types.ObjectId, ref: "Panel", required: false },

    type: { type: String, enum: ["mag", "m3u", "xtream"], required: true },
    status: { type: String, enum: ["pending", "active", "expired", "cancelled"], default: "pending" },
    plan_name: { type: String, default: "" },
    plan_slug: { type: String, default: "" },
    plan_cycle: { type: String, default: "" },

    m3u_url: { type: String, default: "" },

    xtream_host: { type: String, default: "" },
    xtream_username: { type: String, default: "" },
    xtream_password: { type: String, default: "" },

    mag_mac: { type: String, default: "" },
    mag_portal_url: { type: String, default: "" },

    panel_user_id: { type: String, default: "" },
    package_id: { type: String, required: true },
    package_name: { type: String, default: "" },
    device_number: { type: Number, default: 1 }, // Which device (1, 2, etc.)

    activated_at: { type: Date, default: null },
    expires_at: { type: Date, required: true },

    is_manual: { type: Boolean, default: false },
    manual_notes: { type: String, default: "" },

    created_at: { type: Date, default: Date.now },
  },
  { timestamps: true }
);

const Subscription = models.Subscription || model<ISubscription>("Subscription", SubscriptionSchema);
export default Subscription;
