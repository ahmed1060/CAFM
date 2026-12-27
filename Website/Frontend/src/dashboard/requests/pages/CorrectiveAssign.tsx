import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import TopBar from "@/core/components/layout/pages/Topbar";
import {
  Container,
  VStack,
  Skeleton,
  SimpleGrid,
  Button,
  Flex,
  Text,
} from "@chakra-ui/react";
import { useState } from "react";
import { useNavigate, useParams } from "react-router";
import TechnicianGrid from "../components/TechnicianGrid";
import {
  useGetAvailableTechnicians,
  useGetCorrectiveRequest,
} from "../hooks/requestsQueries";
import { useAssignTechnician } from "../hooks/requestsMutations";
import { useTranslation } from "react-i18next";
import type { UsersType } from "@/dashboard/users/types/users.types";
import BaseEmptyState from "@/core/components/ui/emptyStats/BaseEmptyState";
import BasePagination from "@/core/components/ui/tables/BasePagination";
import TechnicianFilters from "../components/TechnicianFilters";

export default function CorrectiveAssign() {
  const { id } = useParams<{ id: string }>();
  const { t } = useTranslation("requests");
  const navigate = useNavigate();
  const [params, setParams] = useState({
    search: "",
    department_id: "",
    page: 1,
    per_page: 8,
  });

  const [selectedTechnician, setSelectedTechnician] =
    useState<UsersType | null>(null);

  const { data: requestResponse, isLoading: isRequestLoading, error } =
    useGetCorrectiveRequest(id!);

  const { data: availableTechnicians, isLoading: isTechniciansLoading } =
    useGetAvailableTechnicians({
      search_key: params.search,
      // The server lists the technicians of the request's own department (P1-32).
      work_order_id: id,
      page: params.page,
      per_page: params.per_page,
    });

  const { mutate: assign, isPending: isAssigning } = useAssignTechnician();

  const request = requestResponse?.data;
  const technicians: UsersType[] = availableTechnicians?.data?.technicians || [];
  const currentTechnicianId = request?.assignedTo?.id;
  const meta = availableTechnicians?.data?.meta;

  const handleFiltersChange = (newFilters: Partial<typeof params>) => {
    setParams((prev) => ({ ...prev, ...newFilters, page: 1 }));
    setSelectedTechnician(null);
  };

  const handleAssign = () => {
    if (!selectedTechnician || !id) return;
    assign({ technicianId: selectedTechnician.id, requestId: id });
  };

  if (error && !requestResponse) return <LoadErrorState error={error} record="work_order" onBack={() => navigate("/corrective-requests")} />;

  return (
    <Container fluid pb={10}>
      <VStack alignItems="stretch" gap={6}>
        <Skeleton loading={isRequestLoading} h="80px">
          <TopBar
            title={request?.wo_number || "..."}
            description={request?.description || "..."}
          />
        </Skeleton>

        <TechnicianFilters
          filters={params}
          onFiltersChange={handleFiltersChange}
          count={technicians.length}
          total={meta?.total || 0}
          fixedDepartment
        />

        {request?.status === 5 && (
          <Text fontSize="sm" color="fg.muted">
            {t("corrective.assign.stays_on_hold")}
          </Text>
        )}

        {isTechniciansLoading ? (
          <SimpleGrid columns={{ base: 1, md: 2 }} gap={6}>
            {[...Array(8)].map((_, i) => (
              <Skeleton key={i} h="200px" rounded="xl" />
            ))}
          </SimpleGrid>
        ) : technicians.length > 0 ? (
          <TechnicianGrid
            technicians={technicians}
            selectedId={selectedTechnician?.id || null}
            currentId={currentTechnicianId}
            onSelect={setSelectedTechnician}
          />
        ) : (
          <BaseEmptyState
            title={t("corrective.assign.empty_state.title")}
            description={t("corrective.assign.empty_state.description")}
          />
        )}

        <Flex
          justify="space-between"
          pt={4}
          alignItems="center"
          gap={4}
          flexDir={{ base: "column-reverse", md: "row-reverse" }}>
          <Button
            colorPalette="brand"
            disabled={!selectedTechnician}
            loading={isAssigning}
            onClick={handleAssign}
            size="lg"
            px={10}>
            {t("corrective.assign.assign_button")}
          </Button>
          <BasePagination
            length={meta?.total || 0}
            page={meta?.current_page || 1}
            pageSize={meta?.per_page || 8}
            onPageChange={(page) => setParams((prev) => ({ ...prev, page }))}
          />
        </Flex>
      </VStack>
    </Container>
  );
}
