import { PanelList } from "./PanelList";

export default function IptvPage() {
  return (
    <section className="space-y-6">
      <div className="space-y-2">
        <h1 className="text-3xl font-manrope font-bold text-foreground">IPTV Providers</h1>
        <p className="text-muted-foreground">
          Manage the pre-installed Strong 8K integration by adding your reseller API credentials.
        </p>
      </div>

      <PanelList />
    </section>
  );
}
