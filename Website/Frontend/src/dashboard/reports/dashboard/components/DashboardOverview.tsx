import { InfoCard } from "@/core/components/ui/cards/InfoCard";
import { GridItem, SimpleGrid } from "@chakra-ui/react";
import {
  LuBriefcase,
  LuFileText,
  LuFolderOpen,
  LuTrendingUp,
  LuUser,
  LuWrench,
} from "react-icons/lu";
import { MdOutlineCheckCircle } from "react-icons/md";
import { AiOutlineCloseCircle } from "react-icons/ai";
import { useTranslation } from "react-i18next";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { useSearchParams } from "react-router";

interface DashboardOverviewProps {
  data: any;
  isLoading: boolean;
}

export default function DashboardOverview({
  data,
  isLoading,
}: DashboardOverviewProps) {
  const { t } = useTranslation();
  const { cards } = data;

  const [searchParams] = useSearchParams();

  const countsObject = Object.fromEntries(
    Object.entries<{ count: number }>(cards || {}).map(([key, value]) => [
      key,
      value.count,
    ]),
  );

  const cardContent = [
    {
      bGLayer: 1111,
      bgColor: "#3B7597",
      title: t("reports_dashboard.overview.soft_services_ppm.title"),
      subtitle: t("reports_dashboard.overview.soft_services_ppm.subtitle"),
      value: countsObject.soft_services_ppm ?? 0,
      mainIcon: <LuBriefcase />,
      goto: "/open-ppms",
      filters: {
        service_class: "1",
        start_date: searchParams.get("start_date") || "",
        end_date: searchParams.get("end_date") || "",
        site_id: searchParams.get("site_id") || "",
      },
    },
    {
      bGLayer: 1111,
      bgColor: "#1E104E",
      title: t("reports_dashboard.overview.hard_services_ppm.title"),
      subtitle: t("reports_dashboard.overview.hard_services_ppm.subtitle"),
      value: countsObject.hard_services_ppm ?? 0,
      mainIcon: <LuWrench />,
      goto: "/open-ppms",
      filters: {
        service_class: "2",
        start_date: searchParams.get("start_date") || "",
        end_date: searchParams.get("end_date") || "",
        site_id: searchParams.get("site_id") || "",
      },
    },
    {
      bGLayer: 900,
      bgColor: "brand.700",
      title: t("reports_dashboard.overview.open_ppms.title"),
      subtitle: t("reports_dashboard.overview.open_ppms.subtitle"),
      value: countsObject.open_ppms_pending ?? 0,
      mainIcon: <LuFileText />,
      goto: "/open-ppms",
      filters: {
        status: "1",
        start_date: searchParams.get("start_date") || "",
        end_date: searchParams.get("end_date") || "",
        site_id: searchParams.get("site_id") || "",
      },
    },
    {
      bGLayer: 900,
      bgColor: "orange.600",
      title: t("reports_dashboard.overview.open_corrective.title"),
      subtitle: t("reports_dashboard.overview.open_corrective.subtitle"),
      value: countsObject.open_corrective ?? 0,
      mainIcon: <LuFolderOpen />,
      goto: "/corrective-requests/pending_assignment",
      filters: {
        status: "1",
        start_date: searchParams.get("start_date") || "",
        end_date: searchParams.get("end_date") || "",
      },
    },
    {
      bGLayer: 900,
      bgColor: "green.600",
      title: t("reports_dashboard.overview.completed.title"),
      subtitle: t("reports_dashboard.overview.completed.subtitle"),
      value: countsObject.completed_ppm ?? 0,
      mainIcon: <MdOutlineCheckCircle />,
      goto: "/open-ppms",
      filters: {
        status: "8",
        start_date: searchParams.get("start_date") || "",
        end_date: searchParams.get("end_date") || "",
        site_id: searchParams.get("site_id") || "",
      },
    },
    {
      bGLayer: 900,
      bgColor: "yellow.600",
      title: t("reports_dashboard.overview.corrective_sla_breaches.title"),
      subtitle: t(
        "reports_dashboard.overview.corrective_sla_breaches.subtitle",
      ),
      value: countsObject.corrective_sla_breaches ?? 0,
      mainIcon: <AiOutlineCloseCircle />,
      goto: "/corrective-requests/overdue",
      filters: {
        status: "9",
        start_date: searchParams.get("start_date") || "",
        end_date: searchParams.get("end_date") || "",
      },
    },
    {
      bGLayer: 900,
      bgColor: "red.600",
      title: t("reports_dashboard.overview.ppm_sla_breaches.title"),
      subtitle: t("reports_dashboard.overview.ppm_sla_breaches.subtitle"),
      value: countsObject.ppm_sla_breaches ?? 0,
      mainIcon: <AiOutlineCloseCircle />,
      goto: "/open-ppms",
      filters: {
        status: "9",
        start_date: searchParams.get("start_date") || "",
        end_date: searchParams.get("end_date") || "",
        site_id: searchParams.get("site_id") || "",
      },
    },
    {
      bGLayer: 60,
      bgColor: "blue.600",
      title: t("reports_dashboard.overview.active_assets.title"),
      subtitle: t("reports_dashboard.overview.active_assets.subtitle"),
      value: countsObject.active_assets ?? 0,
      mainIcon: <LuTrendingUp />,
      goto: "/assets",
      filters: {
        status: "active",
        end_date: searchParams.get("end_date") || "",
        site_id: searchParams.get("site_id") || "",
      },
    },
    {
      bGLayer: 156,
      bgColor: "purple.600",
      title: t("reports_dashboard.overview.active_users.title"),
      subtitle: t("reports_dashboard.overview.active_users.subtitle"),
      value: countsObject.active_users ?? 0,
      mainIcon: <LuUser />,
      goto: "/users",
      filters: {
        status: "1",        
        site_id: searchParams.get("site_id") || "",
      },
    },
    {
      bGLayer: 900,
      bgColor: "#9f2980ff",
      title: t("reports_dashboard.overview.completed_corrective.title"),
      subtitle: t("reports_dashboard.overview.completed_corrective.subtitle"),
      value: countsObject.completed_corrective ?? 0,
      mainIcon: <MdOutlineCheckCircle />,
      goto: "/corrective-requests/closed",
      filters: {
        status: "8",
        start_date: searchParams.get("start_date") || "",
        end_date: searchParams.get("end_date") || "",
      },
    },
  ];

  if (isLoading) {
    return <BaseLoader />;
  }

  return (
    <SimpleGrid
      columns={{ base: 1, sm: 2, md: 3, lg: 3, xl: 4, "2xl": 5 }}
      gap="3"
      my="4"
    >
      {cardContent.map(
        (
          { bGLayer, value, bgColor, title, subtitle, mainIcon, goto, filters },
          index,
        ) => (
          <GridItem key={index}>
            <InfoCard
              bGLayer={bGLayer}
              bgColor={bgColor}
              title={title}
              subtitle={subtitle}
              value={value}
              mainIcon={mainIcon}
              goto={goto}
              filters={filters}
            />
          </GridItem>
        ),
      )}
    </SimpleGrid>
  );
}
