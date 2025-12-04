import { Schema, model, models, Types } from "mongoose";

export interface IBouquetPreset {
    id: string;
    name: string;
}

export interface IPanelSettings {
    selected_bouquet_id?: string;
    selected_bouquet_name?: string;
    default_subscription_months?: number;
    default_country?: string;
    manual_bouquets?: IBouquetPreset[];
}

export interface IPanel {
    provider_key?: string;
    name: string;
    type: string; // "strong8k", "xtream", etc.
    api_url: string;
    api_key: string;
    enabled: boolean;
    is_default: boolean;
    settings: IPanelSettings;
    created_at: Date;
}

const PanelSchema = new Schema<IPanel>(
    {
        provider_key: { type: String, default: "" },
        name: { type: String, required: true },
        type: { type: String, required: true, enum: ["strong8k", "xtream", "custom"] },
        api_url: { type: String, required: true },
        api_key: { type: String, default: "", required: false, trim: true },
        enabled: { type: Boolean, default: true },
        is_default: { type: Boolean, default: false },
        settings: {
            selected_bouquet_id: { type: String, default: "" },
            selected_bouquet_name: { type: String, default: "" },
            default_subscription_months: { type: Number, default: 1 },
            default_country: { type: String, default: "" },
            manual_bouquets: {
                type: [
                    {
                        id: { type: String, trim: true, required: true },
                        name: { type: String, trim: true, required: true },
                    },
                ],
                default: [],
            },
        },
        created_at: { type: Date, default: Date.now },
    },
    { timestamps: true }
);

const Panel = models.Panel || model<IPanel>("Panel", PanelSchema);
export default Panel;
