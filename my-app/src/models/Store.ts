import { Schema, model, models } from "mongoose";

export interface IStore {
  store_id: string;
  store_name?: string;
  domain: string;
  api_key: string;
  language: string;
  active: boolean;
  created_at: Date;
  smtp: {
    host: string;
    port: number;
    secure: boolean;
    username: string;
    password: string;
  };
  notification_email: string;
  telegram: {
    enabled: boolean;
    bot_token: string;
    chat_ids: string[];
  };
  payment: {
    stripe: {
      enabled: boolean;
      publishable_key: string;
      secret_key: string;
      webhook_secret: string;
    };
    paypal: {
      enabled: boolean;
      client_id: string;
      client_secret: string;
    };
  };
  whatsapp_support?: string;
  setup_guide_slug?: string;
}

const StoreSchema = new Schema<IStore>(
  {
    store_id: { type: String, required: true, unique: true },
    store_name: { type: String, default: "" },
    domain: { type: String, required: true, unique: true },
    api_key: { type: String, required: true },
    language: {
      type: String,
      enum: ["english", "french", "spanish", "deutschland", "italian", "swedish", "norway"],
      default: "english",
    },
    active: { type: Boolean, default: true },
    smtp: {
      host: { type: String, default: "" },
      port: { type: Number, default: 587 },
      secure: { type: Boolean, default: false },
      username: { type: String, default: "" },
      password: { type: String, default: "" },
    },
    notification_email: { type: String, default: "" },
    whatsapp_support: { type: String, default: "" },
    setup_guide_slug: { type: String, default: "" },
    telegram: {
      enabled: { type: Boolean, default: false },
      bot_token: { type: String, default: "" },
      chat_ids: { type: [String], default: [] },
    },
    payment: {
      stripe: {
        enabled: { type: Boolean, default: false },
        publishable_key: { type: String, default: "" },
        secret_key: { type: String, default: "" },
        webhook_secret: { type: String, default: "" },
      },
      paypal: {
        enabled: { type: Boolean, default: false },
        client_id: { type: String, default: "" },
        client_secret: { type: String, default: "" },
      },
    },
    created_at: { type: Date, default: Date.now },
  },
  { timestamps: true }
);

const Store = models.Store || model<IStore>("Store", StoreSchema);
export default Store;
