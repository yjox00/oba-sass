import type { DefaultSession } from "next-auth";

declare module "next-auth" {
  interface Session {
    user?: DefaultSession["user"] & {
      id?: string;
      role?: "admin" | "user";
      store_id?: string;
    };
    userId?: string;
  }

  interface User {
    id?: string;
    role?: "admin" | "user";
    store_id?: string;
  }
}

declare module "next-auth/jwt" {
  interface JWT {
    userId?: string;
    role?: "admin" | "user";
    store_id?: string;
  }
}
