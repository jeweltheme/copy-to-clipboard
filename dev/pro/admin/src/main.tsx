import { QueryClient, QueryClientProvider } from "@tanstack/react-query";
import { createRoot } from "react-dom/client";
import { createHashRouter, Outlet, RouterProvider, ScrollRestoration } from "react-router-dom";
import { Footer } from "@/components/shell";
import { ToastProvider } from "@/components/ui/feedback";
import { Analytics } from "@/pages/analytics";
import { Dashboard } from "@/pages/dashboard";
import { RuleEditor } from "@/pages/rule-editor";
import { Rules } from "@/pages/rules";
import { Settings } from "@/pages/settings";
import "./styles.css";

const Layout = () => (
    <div className="flex flex-1 flex-col">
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
            { path: "/settings", element: <Settings /> },
            { path: "*", element: <Dashboard /> },
        ],
    },
]);

/** WordPress only sees one page here, so mark the menu item of the open screen. */
function markMenu() {
    const items = [...document.querySelectorAll<HTMLAnchorElement>("#toplevel_page_copy-to-clipboard .wp-submenu a")];
    const path = router.state.location.pathname;
    const open = items.find((item) => item.hash === `#${path}`) ?? items.find((item) => item.search === location.search && !item.hash);
    items.forEach((item) => {
        item.classList.toggle("current", item === open);
        item.parentElement?.classList.toggle("current", item === open);
        if (item === open) {
            item.setAttribute("aria-current", "page");
        } else {
            item.removeAttribute("aria-current");
        }
    });
}
router.subscribe(markMenu);
markMenu();

const client = new QueryClient({ defaultOptions: { queries: { retry: 1, staleTime: 5 * 60_000, refetchOnWindowFocus: false } } });

createRoot(document.getElementById("copy-to-clipboard-admin-app")!).render(
    <QueryClientProvider client={client}>
        <ToastProvider>
            <RouterProvider router={router} />
        </ToastProvider>
    </QueryClientProvider>
);
