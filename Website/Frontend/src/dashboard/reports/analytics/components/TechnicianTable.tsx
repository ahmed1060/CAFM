import { useState } from "react";
import { Text } from "@chakra-ui/react";
import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import type { TopTechnicianPerformanceItem } from "../types/analytics.types";
import { useTranslation } from "react-i18next";

interface TechnicianPerformanceRow {
  id: number;
  technician: string;
  avg_time: string;
  completed: number;
  sla: number;
}

function formatMinutes(minutes: number) {
  if (!minutes) return "-";
  if (minutes < 60) return `${minutes}m`;
  const hours = Math.floor(minutes / 60);
  const mins = minutes % 60;
  return mins ? `${hours}h ${mins}m` : `${hours}h`;
}

interface TechnicianTableProps {
  topTechnicianPerformance?: TopTechnicianPerformanceItem[];
}

export default function TechnicianTable({
  topTechnicianPerformance,
}: TechnicianTableProps) {
  const { t } = useTranslation();
  const columns: ColumnProps<TechnicianPerformanceRow>[] = [
    {
      id: "technician",
      name: t("reports_analytics.tables.columns.technician"),
      render: (item) => item.technician,
    },
    {
      id: "completed",
      name: t("reports_analytics.tables.columns.completed"),
      render: (item) => (
        <Text fontWeight={"medium"} color={"green"}>
          {item.completed}
        </Text>
      ),
    },
    {
      id: "avg_time",
      name: t("reports_analytics.tables.columns.avg_time"),
      render: (item) => <Text>{item.avg_time}</Text>,
    },
    {
      id: "sla",
      name: t("reports_analytics.tables.columns.sla"),
      render: (item) => (
        <Text fontWeight={"medium"} color={item.sla >= 80 ? "green" : "red"}>
          {item.sla}%
        </Text>
      ),
    },
  ];
  const [page, setPage] = useState(1);
  const [pageSize, setPageSize] = useState(10);
  const [search, setSearch] = useState("");

  const items: TechnicianPerformanceRow[] =
    topTechnicianPerformance?.map((item) => ({
      id: item.technician_id,
      technician: item.full_name,
      completed: item.completed_count,
      avg_time: formatMinutes(item.avg_resolution_minutes),
      sla: item.sla_compliance_percent,
    })) ?? [];

  const filtered = items.filter((p) =>
    p.technician.toLowerCase().includes(search.toLowerCase()),
  );

  return (
    <BaseCard
      title={t("reports_analytics.tables.top_technician_performance")}
      overflow={"auto"}
      w="full"
    >
      <BaseTable<TechnicianPerformanceRow>
        columns={columns}
        items={filtered}
        length={filtered.length}
        page={page}
        pageSize={pageSize}
        onPageChange={setPage}
        onChangePageSize={(val) => setPageSize(Number(val))}
        onSearch={setSearch}
        tableHeadingSlot={false}
        searchProps={{
          display: "none",
        }}
      />
    </BaseCard>
  );
}
