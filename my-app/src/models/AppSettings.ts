import { Schema, model, models } from "mongoose";

const DEFAULT_SETTINGS_DOC_ID = "global_settings";

const PaymentSchema = new Schema(
  {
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
  { _id: false },
);

const ProvisioningSchema = new Schema(
  {
    mode: { type: String, enum: ["auto", "manual"], default: "auto" },
    default_panel: { type: Schema.Types.ObjectId, ref: "Panel" },
    default_subscription_months: { type: Number, default: 1 },
  },
  { _id: false },
);

const BrandingSchema = new Schema(
  {
    brand_name: { type: String, default: "" },
    company_address: { type: String, default: "" },
    support_email: { type: String, default: "" },
  },
  { _id: false },
);

const AppSettingsSchema = new Schema(
  {
    _id: { type: String, default: DEFAULT_SETTINGS_DOC_ID },
    payment: { type: PaymentSchema, default: () => ({}) },
    provisioning: { type: ProvisioningSchema, default: () => ({}) },
    branding: { type: BrandingSchema, default: () => ({}) },
  },
  { collection: "app_settings" },
);

const AppSettings = models.AppSettings || model("AppSettings", AppSettingsSchema);

export { DEFAULT_SETTINGS_DOC_ID };
export default AppSettings;
