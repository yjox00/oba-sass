import { NextRequest, NextResponse } from "next/server";
import { connectDB } from "@/lib/mongodb";
import Panel, { IPanel } from "@/models/Panel";
import { cookies } from "next/headers";
import { ensurePanelProviders } from "@/lib/panels/providerRegistry";
import { Types } from "mongoose";

async function isAdmin(): Promise<boolean> {
    const cookieStore = await cookies();
    const adminSession = cookieStore.get("admin_session");
    return adminSession?.value === "authenticated";
}

type RouteParams = { params: { id: string } };

type ManualBouquetPayload = { id?: string; name?: string };

function buildPanelFilter(id: string) {
    if (Types.ObjectId.isValid(id)) {
        return { _id: new Types.ObjectId(id) };
    }
    return { provider_key: id };
}

function sanitizeManualBouquets(value: unknown) {
    if (!Array.isArray(value)) return [];
    const result: { id: string; name: string }[] = [];
    const dedupe = new Set<string>();

    for (const entry of value as ManualBouquetPayload[]) {
        const id = typeof entry?.id === "string" ? entry.id.trim() : "";
        const name = typeof entry?.name === "string" ? entry.name.trim() : "";
        if (!id || !name) continue;
        const key = `${id.toLowerCase()}|${name.toLowerCase()}`;
        if (dedupe.has(key)) continue;
        dedupe.add(key);
        result.push({ id, name });
        if (result.length >= 50) break;
    }

    return result;
}

export async function GET(_req: NextRequest, { params }: RouteParams) {
    try {
        if (!await isAdmin()) {
            return NextResponse.json({ error: "Unauthorized" }, { status: 401 });
        }

        const { id } = params;
        await connectDB();
        await ensurePanelProviders();

        const panel = await Panel.findOne(buildPanelFilter(id)).lean<IPanel & { _id: Types.ObjectId }>();
        if (!panel) {
            return NextResponse.json({ error: "Panel not found" }, { status: 404 });
        }

        return NextResponse.json({
            panel: {
                ...panel,
                _id: panel._id.toString(),
            },
        });
    } catch (error) {
        console.error("[GET /api/panels/[id]]", error);
        return NextResponse.json(
            { error: error instanceof Error ? error.message : "Failed to load panel" },
            { status: 500 },
        );
    }
}

export async function PUT(req: NextRequest, { params }: RouteParams) {
    try {
        if (!await isAdmin()) {
            return NextResponse.json({ error: "Unauthorized" }, { status: 401 });
        }

        const { id } = params;
        const body = await req.json();
        await connectDB();
        await ensurePanelProviders();

        if (typeof body.api_key === "string") {
            body.api_key = body.api_key.trim();
        }

        if (body.settings && typeof body.settings === "object") {
            const settingsPayload = { ...body.settings };
            if (Array.isArray(settingsPayload.manual_bouquets)) {
                settingsPayload.manual_bouquets = sanitizeManualBouquets(settingsPayload.manual_bouquets);
            }
            body.settings = settingsPayload;
        }

        const targetFilter = buildPanelFilter(id);

        if (body.is_default) {
            if ("_id" in targetFilter) {
                await Panel.updateMany(
                    { _id: { $ne: targetFilter._id } },
                    { is_default: false },
                );
            } else if ("provider_key" in targetFilter) {
                await Panel.updateMany(
                    { provider_key: { $ne: targetFilter.provider_key } },
                    { is_default: false },
                );
            }
        }

        let panel = await Panel.findOneAndUpdate(
            targetFilter,
            { $set: body },
            { new: true }
        );
        if (!panel && typeof body.provider_key === "string" && body.provider_key.trim()) {
            panel = await Panel.findOneAndUpdate(
                { provider_key: body.provider_key.trim() },
                { $set: body },
                { new: true }
            );
        }
        if (!panel) {
            return NextResponse.json({ error: "Panel not found" }, { status: 404 });
        }

        const responsePayload = {
            panel: {
                ...panel.toObject(),
                _id: panel._id.toString(),
            },
        };

        return NextResponse.json(responsePayload);
    } catch (error) {
        console.error("[PUT /api/panels/[id]]", error);
        return NextResponse.json(
            { error: error instanceof Error ? error.message : "Failed to update panel" },
            { status: 500 },
        );
    }
}

export async function DELETE() {
    return NextResponse.json(
        { error: "Deleting IPTV providers is not allowed. Disable provisioning instead." },
        { status: 405 }
    );
}
