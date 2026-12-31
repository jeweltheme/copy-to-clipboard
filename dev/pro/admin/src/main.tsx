import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { createRoot } from "react-dom/client";
import { createHashRouter, Outlet, RouterProvider, ScrollRestoration } from "react-router-dom";
import { Footer } from "@/components/shell";
import { ToastProvider } from "@/components/ui/feedback";
import { Analytics } from "@/pages/analytics";
import { Dashboard } from "@/pages/dashboard";
import { RuleEditor } from "@/pages/rule-editor";
import { Rules } from "@/pages/rules";
import "./styles.css";

const Layout = () => (
    <div className="flex min-h-[calc(100vh-32px)] flex-col">
        <Outlet />
        <Footer />
        <ScrollRestoration />
    </div>
);

const router = createHashRouter([
    {
        element: <Layout />,
        children: [
            { path: "/", element: <Dashboard /> },
            { path: "/rules", element: <Rules /> },
            { path: "/rules/:id", element: <RuleEditor /> },
            { path: "/analytics", element: <Analytics /> },
            { path: "*", element: <Dashboard /> },
        ],
    },
]);

const client = new QueryClient({ defaultOptions: { queries: { retry: 1, staleTime: 5 * 60_000, refetchOnWindowFocus: false } } });

createRoot(document.getElementById("copy-to-clipboard-admin-app")!).render(
    <QueryClientProvider client={client}>
        <ToastProvider>
            <RouterProvider router={router} />
        </ToastProvider>
    </QueryClientProvider>
);
