import { NextResponse } from "next/server";
import { connectDB } from "@/lib/mongodb";
import Panel, { IPanel } from "@/models/Panel";
import { ensurePanelProviders } from "@/lib/panels/providerRegistry";
import { Types } from "mongoose";

export async function GET() {
    try {
        await connectDB();
        await ensurePanelProviders();

        const panels = await Panel.find().sort({ created_at: -1 }).lean<(IPanel & { _id: Types.ObjectId })[]>();
        const sanitized = panels.map((panel) => ({
            _id: panel._id.toString(),
            provider_key: panel.provider_key || "strong8k",
            name: panel.name,
            api_url: panel.api_url,
            enabled: panel.enabled,
            is_default: panel.is_default,
            settings: panel.settings || {},
            has_api_key: Boolean(panel.api_key),
        }));

        return NextResponse.json(sanitized);
    } catch (error) {
        return NextResponse.json(
            { error: error instanceof Error ? error.message : "Failed to load panels" },
            { status: 500 },
        );
    }
}

export async function POST() {
    return NextResponse.json(
        { error: "Panels are managed automatically. Use the edit action to change API credentials." },
        { status: 405 }
    );
}
