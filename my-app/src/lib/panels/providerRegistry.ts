import Panel from "@/models/Panel";

const PROVIDERS = [
  {
    key: "strong8k",
    name: "Strong 8K IPTV",
    type: "strong8k",
    api_url: "https://my8k.me/api/api.php",
  },
];

export async function ensurePanelProviders() {
  for (const provider of PROVIDERS) {
    await Panel.findOneAndUpdate(
      { provider_key: provider.key },
      {
        $setOnInsert: {
          provider_key: provider.key,
          name: provider.name,
          type: provider.type,
          api_url: provider.api_url,
          api_key: "",
          enabled: true,
          is_default: false,
          settings: {},
        },
      },
      { upsert: true, new: true, setDefaultsOnInsert: true, runValidators: false }
    );
  }

  const hasDefault = await Panel.exists({ is_default: true });
  if (!hasDefault) {
    await Panel.findOneAndUpdate(
      { provider_key: PROVIDERS[0]?.key },
      { is_default: true }
    );
  }
}

export function getProviderMetadata(key: string | undefined) {
  if (!key) return null;
  return PROVIDERS.find((provider) => provider.key === key) ?? null;
}
