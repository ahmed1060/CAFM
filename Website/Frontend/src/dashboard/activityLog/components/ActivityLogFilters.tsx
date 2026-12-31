import { useEffect, useRef, useState } from "react";
import { Input, SimpleGrid } from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import FiltersContainer from "@/core/components/ui/filters/FiltersContainer";
import BaseField from "@/core/components/ui/form/BaseField";
import BaseSelect from "@/core/components/ui/form/BaseSelect";
import { useGetAllCompanies } from "@/dashboard/companies/hooks/companiesQueries";
import { useGetAllSites } from "@/dashboard/sites/hooks/sitesQueries";
import { useGetAllUsers } from "@/dashboard/users/hooks/usersQueries";
import { AREAS, NO_FILTERS, type ActivityFilters } from "../types";

interface ActivityLogFiltersProps {
  filters: ActivityFilters;
  count: number;
  total: number;
  onChange: (filters: ActivityFilters) => void;
}

export default function ActivityLogFilters({ filters, count, total, onChange }: ActivityLogFiltersProps) {
  const { t, i18n } = useTranslation("activity_log");
  const language = i18n.language === "ar" ? "ar" : "en";
  const [search, setSearch] = useState(filters.search);
  const timer = useRef<ReturnType<typeof setTimeout> | undefined>(undefined);
  useEffect(() => () => clearTimeout(timer.current), []);

  const users = useGetAllUsers({});
  const companies = useGetAllCompanies({});
  const sites = useGetAllSites(filters.company_id ? { company_id: filters.company_id } : {});

  const set = (change: Partial<ActivityFilters>) => onChange({ ...filters, search, ...change });
  const all = { label: t("filters.all"), value: "" };

  const lists = [
    {
      key: "area" as const,
      options: AREAS.map((area) => ({ label: t(`areas.${area}`), value: area as string })),
    },
    {
      key: "actor_id" as const,
      loading: users.isFetching,
      options: (users.data?.data?.data ?? []).map((user) => ({ label: user.full_name, value: String(user.id) })),
    },
    {
      key: "company_id" as const,
      loading: companies.isFetching,
      options: (companies.data?.data?.data ?? []).map((company) => ({ label: company.name, value: String(company.id) })),
    },
    {
      key: "site_id" as const,
      loading: sites.isFetching,
      options: (sites.data?.data?.data ?? []).map((site) => ({
        label: site.name?.[language] || site.name?.en || site.name?.ar || "",
        value: String(site.id),
      })),
    },
  ];
  const labels = {
    area: t("filters.area"),
    actor_id: t("filters.person"),
    company_id: t("filters.company"),
    site_id: t("filters.site"),
  };

  return (
    <FiltersContainer
      count={count}
      total={total}
      showReset
      resetDisabled={JSON.stringify(filters) === JSON.stringify(NO_FILTERS)}
      onReset={() => {
        setSearch("");
        onChange(NO_FILTERS);
      }}>
      <SimpleGrid columns={{ base: 1, md: 2, xl: 4 }} gap={4} alignItems="end">
        <BaseField label={t("filters.search")}>
          <Input
            value={search}
            placeholder={t("filters.search_hint")}
            onChange={(event) => {
              const value = event.target.value;
              setSearch(value);
              clearTimeout(timer.current);
              timer.current = setTimeout(() => onChange({ ...filters, search: value }), 500);
            }}
          />
        </BaseField>
        {lists.map(({ key, options, loading }) => (
          <BaseField key={key} label={labels[key]}>
            <BaseSelect
              w="full"
              loading={loading}
              value={[filters[key]]}
              options={[all, ...options]}
              onValueChange={(event) => {
                const value = event.value[0] ?? "";
                // Another client: a site of the old one would leave the list empty.
                set(key === "company_id" ? { company_id: value, site_id: "" } : { [key]: value });
              }}
            />
          </BaseField>
        ))}
        <BaseField label={t("filters.from")}>
          <Input
            type="date"
            value={filters.start_date}
            max={filters.end_date || undefined}
            onChange={(event) => set({ start_date: event.target.value })}
          />
        </BaseField>
        <BaseField label={t("filters.to")}>
          <Input
            type="date"
            value={filters.end_date}
            min={filters.start_date || undefined}
            onChange={(event) => set({ end_date: event.target.value })}
          />
        </BaseField>
        <BaseField label={t("filters.notifications")}>
          <BaseSelect
            w="full"
            value={[filters.with_notifications]}
            options={[
              { label: t("filters.notifications_hidden"), value: "" },
              { label: t("filters.notifications_shown"), value: "1" },
            ]}
            onValueChange={(event) => set({ with_notifications: event.value[0] ?? "" })}
          />
        </BaseField>
      </SimpleGrid>
    </FiltersContainer>
  );
}
