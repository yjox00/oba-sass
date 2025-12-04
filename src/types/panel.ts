export type PanelBouquetPreset = {
  id: string;
  name: string;
};

export type PanelSettings = {
  selected_bouquet_id?: string;
  selected_bouquet_name?: string;
  default_subscription_months?: number;
  default_country?: string;
  manual_bouquets?: PanelBouquetPreset[];
};

export type PanelRecord = {
  _id: string;
  provider_key?: string;
  name: string;
  api_url: string;
  api_key?: string;
  enabled?: boolean;
  is_default: boolean;
  has_api_key?: boolean;
  settings?: PanelSettings;
};
