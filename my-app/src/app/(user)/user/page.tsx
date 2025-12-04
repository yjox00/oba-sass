import { getServerSession } from "next-auth";
import { redirect } from "next/navigation";

import { authOptions } from "@/lib/auth/authOptions";
import { fetchClientAreaSnapshot, type ClientAreaSnapshot } from "@/lib/clientArea";
import { UserDashboardClient } from "./UserDashboardClient";

export default async function UserDashboardPage({
  searchParams,
}: {
  searchParams?: Record<string, string | string[] | undefined>;
}) {
  const session = await getServerSession(authOptions);
  if (!session?.user?.id) {
    redirect("/login");
  }

  const snapshot = await fetchClientAreaSnapshot(session.user.id, session.user.email);
  if (!snapshot) {
    redirect("/login");
  }

  const safeSnapshot = JSON.parse(JSON.stringify(snapshot)) as ClientAreaSnapshot;
  const tabParam = typeof searchParams?.tab === "string" ? searchParams.tab.toLowerCase() : "";
  const tabAliases: Record<string, "overview" | "subscriptions" | "invoices" | "trial"> = {
    overview: "overview",
    invoices: "invoices",
    invoice: "invoices",
    subscriptions: "subscriptions",
    subscription: "subscriptions",
    trials: "trial",
    trial: "trial",
  };
  const initialTab = tabAliases[tabParam];

  return <UserDashboardClient snapshot={safeSnapshot} initialTab={initialTab} />;
}
