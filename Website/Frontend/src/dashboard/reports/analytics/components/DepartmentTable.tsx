import { useState } from "react";
import { Text } from "@chakra-ui/react";
import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import type { DepartmentPerformanceItem } from "../types/analytics.types";
import { departmentRows, type DepartmentPerformanceRow } from "./departmentRows";
import { useTranslation } from "react-i18next";

interface DepartmentTableProps {
  departmentPerformance?: DepartmentPerformanceItem[];
}

/** Performance per department (P1-31, D1), from the report's department_performance. */
export default function DepartmentTable({
  departmentPerformance,
}: DepartmentTableProps) {
  const { t, i18n } = useTranslation();
  const columns: ColumnProps<DepartmentPerformanceRow>[] = [
    {
      id: "department",
      name: t("reports_analytics.tables.columns.department"),
      render: (item) => item.department,
    },
    {
      id: "total",
      name: t("reports_analytics.tables.columns.total"),
      render: (item) => `${item.total}`,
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

  const items = departmentRows(departmentPerformance, i18n.language);

  const filtered = items.filter((p) =>
    p.department.toLowerCase().includes(search.toLowerCase()),
  );

  return (
    <BaseCard
      title={t("reports_analytics.tables.department_performance")}
      overflow={"auto"}
      w="full"
    >
      <BaseTable<DepartmentPerformanceRow>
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
