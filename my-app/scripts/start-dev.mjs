#!/usr/bin/env node
import { spawn } from "child_process";
import { existsSync, readFileSync, unlinkSync, rmSync } from "fs";
import { resolve } from "path";
import { createServer } from "net";

function readPortFromEnvFile() {
  const envPath = resolve(process.cwd(), ".env.local");
  if (!existsSync(envPath)) {
    return null;
  }

  try {
    const lines = readFileSync(envPath, "utf8").split(/\r?\n/);
    for (const raw of lines) {
      const line = raw.trim();
      if (!line || line.startsWith("#")) continue;
      if (!line.startsWith("NEXT_DEV_PORT")) continue;
      const [, value = ""] = line.split("=", 2);
      const cleaned = value.replace(/['"]/g, "").trim();
      if (cleaned) {
        return cleaned;
      }
    }
  } catch {
    // ignore parsing issues and fall back
  }

  return null;
}

function checkHost(port, host) {
  return new Promise((resolve) => {
    const tester = createServer();
    tester.once("error", (err) => {
      tester.close(() => {
        resolve({ ok: false, err });
      });
    });
    tester.once("listening", () => {
      tester.close(() => resolve({ ok: true }));
    });
    try {
      tester.listen(port, host);
    } catch (err) {
      resolve({ ok: false, err });
    }
  });
}

async function checkPortAvailable(port) {
  const hostsToTest = ["::", "0.0.0.0"];
  for (const host of hostsToTest) {
    // eslint-disable-next-line no-await-in-loop
    const result = await checkHost(port, host);
    if (!result.ok) {
      if (result.err?.code === "EADDRINUSE") {
        return false;
      }
      // Some other error likely means the host isn't supported (e.g. IPv6 disabled)
      if (result.err?.code === "EAFNOSUPPORT" || result.err?.code === "EADDRNOTAVAIL") {
        continue;
      }
      throw result.err;
    }
  }
  return true;
}

async function findAvailablePort(startPort, maxAttempts = 10) {
  const numeric = Number(startPort) || 3000;
  for (let attempt = 0; attempt < maxAttempts; attempt += 1) {
    const candidate = numeric + attempt;
    // eslint-disable-next-line no-await-in-loop
    const free = await checkPortAvailable(candidate);
    if (free) {
      return { port: String(candidate), bumped: attempt > 0 };
    }
  }
  throw new Error(
    `Unable to find a free port starting from ${startPort}. Consider setting NEXT_DEV_PORT in .env.local.`,
  );
}

async function main() {
  const resolvedPort =
    process.env.NEXT_DEV_PORT ||
    process.env.PORT ||
    readPortFromEnvFile() ||
    "3000";

  const port = String(resolvedPort).trim() || "3000";
  const { port: availablePort, bumped } = await findAvailablePort(port, 20);

  const env = { ...process.env, PORT: availablePort, NEXT_DEV_PORT: availablePort };

  console.log(`[dev] Starting Next.js on http://localhost:${availablePort}`);
  if (bumped) {
    console.warn(
      `[dev] Port ${port} was busy. Using ${availablePort} instead. Update NEXT_DEV_PORT and Stripe CLI accordingly.`,
    );
  }
  console.log("[dev] Stripe CLI must forward to the same port for webhooks to work.");

  const nextDir = resolve(process.cwd(), ".next");
  const lockFile = resolve(nextDir, "dev/lock");

  if (existsSync(lockFile)) {
    try {
      unlinkSync(lockFile);
      console.warn("[dev] Removed stale Next.js dev lock");
    } catch (error) {
      console.warn("[dev] Could not remove .next/dev/lock (maybe another process still uses it).");
      console.warn("[dev] Continuing without deleting it. If startup fails, close other dev servers.");
    }
  }

  const shouldCleanNext =
    process.env.NEXT_DEV_SKIP_CLEAN !== "true" &&
    (process.platform === "win32" || process.env.NEXT_DEV_FORCE_CLEAN === "true");

  if (shouldCleanNext && existsSync(nextDir)) {
    try {
      rmSync(nextDir, { recursive: true, force: true });
      console.warn("[dev] Cleared previous .next directory to avoid Windows file locks");
    } catch (error) {
      console.warn("[dev] Unable to remove .next directory. Another process might still be using it.");
      console.warn("[dev] Set NEXT_DEV_SKIP_CLEAN=true to skip this step, or close the other process.");
    }
  }

  const runner = process.platform === "win32" ? "npx.cmd" : "npx";
  const child = spawn(runner, ["next", "dev", "--webpack", "--port", availablePort], {
    stdio: "inherit",
    env,
    shell: process.platform === "win32",
  });

  child.on("exit", (code) => {
    process.exit(code ?? 0);
  });
}

main().catch((error) => {
  console.error(error);
  process.exit(1);
});
