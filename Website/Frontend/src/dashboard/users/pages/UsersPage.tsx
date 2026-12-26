import TopBar from "@/core/components/layout/pages/Topbar";
import { Box, Button, Container, HStack, Icon, VStack } from "@chakra-ui/react";
import { LuUserPlus } from "react-icons/lu";
import { useEffect, useState } from "react";
import {
  useNavigate,
  useParams,
  useLocation,
  useSearchParams,
} from "react-router";
import UsersOverview from "../components/UsersOverview";
import UsersFilters from "../components/UsersFilters";
import UsersProfileTable from "../components/UsersTable";
import type { UsersFiltersTypes } from "../types/users.types";
import { useTranslation } from "react-i18next";
import { useGetUsersList, useGetUsersStats } from "../hooks/usersQueries";
import { usePermissions } from "@/core/hooks/usePermissions";

export default function UsersPage() {
  const { checkPermission } = usePermissions();
  const { id } = useParams();
  const { t } = useTranslation("users");
  const [filtersParams, setFiltersParams] = useSearchParams();
  const [params, setParams] = useState<UsersFiltersTypes>({
    page: Number(filtersParams.get("page")) || 1,
    per_page: Number(filtersParams.get("per_page")) || 10,
    search_key: filtersParams.get("search_key") || "",
    role: filtersParams.get("role") || "",
    status: filtersParams.get("status") || "",
    site_id: filtersParams.get("site_id") || "",
  });

  const navigate = useNavigate();
  const location = useLocation();

  const handleFiltersChange = (filters: Partial<UsersFiltersTypes>) => {
    setParams((prev) => ({
      ...prev,
      ...filters,
      page: 1,
    }));
  };

  const handlePageChange = (page: number) => {
    setParams((prev) => ({ ...prev, page }));
  };

  const handlePageSizeChange = (value: string) => {
    setParams((prev) => ({ ...prev, per_page: Number(value), page: 1 }));
  };

  const { data: usersStats, isLoading: usersStatsLoading } =
    useGetUsersStats(params);

  const { data, isFetching } = useGetUsersList(params);

  const users = data?.data?.data || [];
  // const meta = data?.data?.meta;



  useEffect(() => {
    if (id) {
      setParams((prev) => ({ ...prev, site_id: id }));
    }
  }, [id]);

  useEffect(() => {
    const queryParams = new URLSearchParams();
    Object.entries(params).forEach(([key, value]) => {
      if (value) {
        queryParams.set(key, value);
      }
    });
    setFiltersParams(queryParams, { replace: true });
  }, [params]);

  // this use effect is to apply filters from dashboard overview
  const stateFilters = location.state?.filters;
  useEffect(() => {
    if (stateFilters) {
      setParams((prev) => ({
        ...prev,
        ...stateFilters,
      }));
    }
  }, [location.state]);



  return (
    <Container>
      <VStack gap={6} align="stretch">
        <TopBar
          title={t("header.title")}
          description={t("header.description")}
          props={{ flexDirection: { base: "column", md: "row" } }}
        />
        <UsersOverview stats={usersStats?.data?.data} isLoading={usersStatsLoading} />
        <UsersFilters
          count={users.length}
          total={usersStats?.data?.data?.total_users ?? null}
          onFiltersChange={handleFiltersChange}
          filters={stateFilters}
        />
        <Box w="full">
          <UsersProfileTable
            users={users}
            length={usersStats?.data?.data?.total_users || 20}
            isLoading={isFetching}
            tableHeadingSlot={
              <HStack flexWrap="wrap" w="full" justifyContent="flex-end">
                {checkPermission("users.create") && (
                  <Button
                    bg="brand.600"
                    size="sm"
                    onClick={() => navigate("/users/add_user")}>
                    <Icon as={LuUserPlus} />
                    {t("actions.add_user")}
                  </Button>
                )}
              </HStack>
            }
            page={params?.page}
            per_page={params?.per_page}
            onPageChange={handlePageChange}
            onPageSizeChange={handlePageSizeChange}
            onSearch={(val) => handleFiltersChange({ search_key: val })}
          />
        </Box>
      </VStack>
    </Container>
  );
}
