import { NextAuthOptions } from "next-auth";
import CredentialsProvider from "next-auth/providers/credentials";
import { connectDB } from "@/lib/mongodb";
import Customer from "@/models/Customer";
import CustomerLoginToken from "@/models/CustomerLoginToken";
import { verifyPassword } from "@/lib/utils/verifyPassword";

type AuthUser = {
  id: string;
  email?: string;
  name?: string;
  role: "admin" | "user";
  store_id?: string;
};

const ADMIN_EMAIL = process.env.ADMIN_EMAIL;

export const authOptions: NextAuthOptions = {
  session: {
    strategy: "jwt",
  },
  secret: process.env.NEXTAUTH_SECRET,
  providers: [
    CredentialsProvider({
      name: "Credentials",
      credentials: {
        email: { label: "Email", type: "email" },
        password: { label: "Password", type: "password" },
        token: { label: "One-time token", type: "text" },
      },
      async authorize(credentials) {
        await connectDB();

        if (credentials?.token) {
          const loginToken = await CustomerLoginToken.findOne({
            token: credentials.token,
            expires_at: { $gt: new Date() },
          }).lean();
          if (!loginToken) {
            return null;
          }
          const user = await Customer.findById(loginToken.customer);
          if (!user) return null;
          await CustomerLoginToken.updateOne(
            { _id: loginToken._id },
            { $set: { consumed_at: new Date() } },
          );

          const authUser: AuthUser = {
            id: user._id.toString(),
            email: user.email,
            name: user.name,
            role: ADMIN_EMAIL && user.email === ADMIN_EMAIL ? "admin" : "user",
            store_id: user.store_id?.toString(),
          };
          return authUser;
        }

        if (!credentials?.email || !credentials?.password) {
          throw new Error("Missing credentials");
        }

        const user = await Customer.findOne({ email: credentials.email });
        if (!user) return null;

        const isValid = await verifyPassword(credentials.password, user.password_hash);
        if (!isValid) return null;

        const role: "admin" | "user" =
          ADMIN_EMAIL && credentials.email === ADMIN_EMAIL ? "admin" : "user";

        const authUser: AuthUser = {
          id: user._id.toString(),
          email: user.email,
          name: user.name,
          role,
          store_id: user.store_id?.toString(),
        };

        return authUser;
      },
    }),
  ],
  callbacks: {
    async jwt({ token, user }) {
      if (user) {
        const u = user as AuthUser;
        token.userId = u.id;
        token.role = u.role;
        token.store_id = u.store_id;
      }
      return token;
    },
    async session({ session, token }) {
      if (session.user) {
        session.user.id = token.userId as string;
        session.user.role = (token.role as "admin" | "user") ?? "user";
        session.user.store_id = token.store_id as string | undefined;
      }
      session.userId = token.userId as string | undefined;
      return session;
    },
  },
  pages: {
    signIn: "/login",
  },
};
