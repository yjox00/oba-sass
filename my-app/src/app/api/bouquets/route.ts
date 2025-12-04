import { NextResponse } from "next/server";
import { connectDB } from "@/lib/mongodb";
import Panel, { IBouquetPreset } from "@/models/Panel";
import { Strong8kPanel } from "@/lib/panels/strong8k";
import { ensurePanelProviders } from "@/lib/panels/providerRegistry";

/**
 * GET /api/bouquets
 * Fetches available bouquets from the default Strong 8K panel
 */
function normalizeManualBouquets(presets?: IBouquetPreset[]) {
    if (!presets || !Array.isArray(presets)) return [];
    const dedupe = new Set<string>();

    return presets
        .map((entry) => ({
            id: entry?.id?.toString().trim() || "",
            name: entry?.name?.toString().trim() || "",
        }))
        .filter((entry) => {
            if (!entry.id || !entry.name) return false;
            const key = `${entry.id.toLowerCase()}|${entry.name.toLowerCase()}`;
            if (dedupe.has(key)) return false;
            dedupe.add(key);
            return true;
        })
        .slice(0, 100);
}

export async function GET() {
    try {
        await connectDB();
        await ensurePanelProviders();

        // Get default panel
        const panel = await Panel.findOne({ enabled: true, is_default: true }).lean();

        if (!panel) {
            return NextResponse.json({ error: "No default panel configured" }, { status: 404 });
        }

        const manualBouquets = normalizeManualBouquets(panel.settings?.manual_bouquets);
        if (manualBouquets.length > 0) {
            return NextResponse.json({
                source: "manual",
                bouquets: manualBouquets,
            });
        }

        if (panel.type !== 'strong8k') {
            return NextResponse.json({ error: "Default panel is not Strong 8K" }, { status: 400 });
        }

        const panelService = new Strong8kPanel(panel.api_url, panel.api_key);
        const bouquets = await panelService.getBouquets();

        // Return bouquets in a clean format
        return NextResponse.json({
            source: "panel",
            bouquets: Array.isArray(bouquets) ? bouquets : [],
        });

    } catch (error) {
        console.error('[GET /api/bouquets] Error:', error);
        return NextResponse.json({
            error: error instanceof Error ? error.message : "Failed to fetch bouquets"
        }, { status: 500 });
    }
}
