import BasicCard from "@/core/components/ui/cards/BasicCard";
import { GridItem, SimpleGrid } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useGetOpenPpmsStats } from "../hooks/ppmsQueries";

import type { OpenPPMsFiltersType } from "../types/ppms.types";
import { LuCircleAlert, LuClock, LuUserPlus } from "react-icons/lu";
import { BsCheckCircle } from "react-icons/bs";

interface OpenPPMsOverviewProps {
  params?: OpenPPMsFiltersType;
}

export default function OpenPPMsOverview({ params }: OpenPPMsOverviewProps) {
  const { t } = useTranslation("ppms");
  const { data, isFetching } = useGetOpenPpmsStats(params);
  const stats = data?.data?.data;

  return (
    <SimpleGrid
      columns={{
        base: 1,
        sm: 2,
        md: 3,
        lg: 4,
        "2xl": 5,
      }}
      gap={4}>
      <GridItem>
        <BasicCard
          title={t("open_ppms_stats.pending")}
          value={stats?.pending?.toLocaleString() || "0"}
          isLoading={isFetching}
          icon={<LuClock />}
          iconBg="yellow.100"
          iconColor="yellow.500"
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("open_ppms_stats.assigned")}
          value={stats?.assigned?.toLocaleString() || "0"}
          isLoading={isFetching}
          icon={<LuUserPlus />}
          iconBg="gray.100"
          iconColor="gray.500"
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("open_ppms_stats.in_progress")}
          value={stats?.in_progress?.toLocaleString() || "0"}
          isLoading={isFetching}
          icon={<LuCircleAlert />}
          iconBg="blue.100"
          iconColor="blue.500"
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("open_ppms_stats.completed")}
          value={stats?.completed?.toLocaleString() || "0"}
          isLoading={isFetching}
          icon={<BsCheckCircle />}
          iconBg="green.100"
          iconColor="green.500"
        />
      </GridItem>
      <GridItem>
        <BasicCard
          title={t("open_ppms_stats.overdue")}
          value={stats?.overdue?.toLocaleString() || "0"}
          isLoading={isFetching}
          icon={<LuCircleAlert />}
          iconBg="red.100"
          iconColor="red.500"
        />
      </GridItem>
    </SimpleGrid>
  );
}
