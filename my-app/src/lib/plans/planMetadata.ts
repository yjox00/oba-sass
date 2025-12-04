const TIER_DURATION_MAP: Record<string, number> = {
  starter: 1,
  growth: 3,
  scale: 6,
  enterprise: 12,
};

const formatDurationLabel = (months: number) => {
  if (!Number.isFinite(months) || months <= 1) {
    return "1 Month";
  }
  return `${months} Months`;
};

const normalisePlanString = (value?: string | null) =>
  (value || "").toLowerCase();

export const inferPlanDurationMetadata = (
  planSlug?: string | null,
  planName?: string | null,
) => {
  const haystack = `${normalisePlanString(planSlug)} ${normalisePlanString(planName)}`;
  for (const [tier, months] of Object.entries(TIER_DURATION_MAP)) {
    if (haystack.includes(tier)) {
      return {
        durationMonths: months,
        cycleLabel: formatDurationLabel(months),
      };
    }
  }

  return {
    durationMonths: 1,
    cycleLabel: formatDurationLabel(1),
  };
};

export const resolveCycleLabel = (months?: number | null, fallback?: string) => {
  if (Number.isFinite(months) && months && months > 0) {
    return formatDurationLabel(months);
  }
  return fallback || formatDurationLabel(1);
};

export { TIER_DURATION_MAP };
