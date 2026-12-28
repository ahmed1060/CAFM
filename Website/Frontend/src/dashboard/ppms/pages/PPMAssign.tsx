import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import TopBar from "@/core/components/layout/pages/Topbar";
import {
  Container,
  VStack,
  Skeleton,
  SimpleGrid,
  Button,
  Flex,
  HStack,
  Icon,
  Text,
} from "@chakra-ui/react";
import { useEffect, useState } from "react";
import { useLocation, useNavigate, useParams } from "react-router";
import TechnicianFilters from "@/dashboard/requests/components/TechnicianFilters";
import TechnicianGrid from "@/dashboard/requests/components/TechnicianGrid";
import {
  useGetAvailableTechnicians,
  useGetOpenPPM,
} from "../hooks/ppmsQueries";
import {
  useAssignPPMTechnician,
  useOpenPPMsBulkActions,
} from "../hooks/ppmsMutations";
import { useTranslation } from "react-i18next";
import type { UsersType } from "@/dashboard/users/types/users.types";
import BaseEmptyState from "@/core/components/ui/emptyStats/BaseEmptyState";
import BasePagination from "@/core/components/ui/tables/BasePagination";
import { BsArrowLeft } from "react-icons/bs";

export default function PPMAssign() {
  const { id } = useParams<{ id: string }>();
  const { t } = useTranslation("ppms");
  const [params, setParams] = useState({
    search: "",
    department_id: "",
    page: 1,
    per_page: 8,
  });
  const navigate = useNavigate();

  const { state: bulkIds } = useLocation();
  const isBulkAssign = bulkIds?.ids !== undefined && bulkIds?.ids !== null;
  const isSingleAssign = id !== undefined && id !== null;

  const [selectedTechnician, setSelectedTechnician] =
    useState<UsersType | null>(null);

  const { data: requestResponse, isLoading: isRequestLoading, error } = useGetOpenPPM(
    id!,
  );
  // assign multiple ppms
  const { mutate: assignOpenPPMs, isPending: isAssigningBulk } =
    useOpenPPMsBulkActions();

  // One order: technicians come from its department (P1-32, contract C4); bulk keeps the filter.
  const orderDepartmentId = isSingleAssign
    ? (requestResponse?.data?.data as { department?: { id?: number } | null } | undefined)
        ?.department?.id
    : undefined;

  const { data: techniciansResponse, isLoading: isTechniciansLoading } =
    useGetAvailableTechnicians({
      search_key: params.search,
      department_id: orderDepartmentId
        ? String(orderDepartmentId)
        : params.department_id || undefined,
      page: params.page,
      per_page: params.per_page,
    });

  const { mutate: assign, isPending: isAssigning } = useAssignPPMTechnician();

  const request = requestResponse?.data?.data;
  const technicians = techniciansResponse?.data?.technicians || [];
  const meta = techniciansResponse?.data?.meta;

  useEffect(() => {
    if (bulkIds?.ids === undefined && id === undefined) {
      navigate("/open-ppms", { replace: true, state: null });
    }
  }, []);

  const handleFiltersChange = (newFilters: Partial<typeof params>) => {
    setParams((prev) => ({ ...prev, ...newFilters, page: 1 }));
    setSelectedTechnician(null);
  };

  const handleAssign = () => {
    if (!selectedTechnician) return;

    // bulk assign
    if (isBulkAssign && bulkIds?.ids) {
      assignOpenPPMs(
        {
          ids: bulkIds.ids,
          action: "assign",
          assigned_to: selectedTechnician.id,
        },
        {
          onSuccess: () => {
            navigate("/open-ppms", { replace: true, state: null });
          },
        },
      );
      return;
    }

    // single assign
    if (isSingleAssign && id) {
      assign({ technicianId: selectedTechnician.id, requestId: id });
    }
  };

  if (isSingleAssign && error && !requestResponse) return <LoadErrorState error={error} record="work_order" onBack={() => navigate("/open-ppms")} />;

  return (
    <Container fluid pb={10} py={4}>
      <VStack alignItems="stretch" gap={6}>
        <Button
          onClick={() =>
            navigate(isSingleAssign ? `/open-ppms/${id}` : "/open-ppms", { replace: true, state: null })
          }
          variant="outline"
          alignSelf="start">
          <Icon as={BsArrowLeft} className="rtl-flip" />
          {t("translation:actions.back")}
        </Button>
        <HStack w="full" gap={4} align="center" justifyContent="space-between">
          {!bulkIds ? (
            <Skeleton loading={isRequestLoading} h="80px">
              <TopBar
                title={request?.wo_number || "- - -"}
                description={request?.description || "- - -"}
              />
            </Skeleton>
          ) : (
            <TopBar
              title={
                t("view.assign_button") +
                " " +
                (bulkIds?.ids?.length || "- -") +
                " PPMs"
              }
            />
          )}
        </HStack>

        <TechnicianFilters
          filters={params}
          onFiltersChange={handleFiltersChange}
          count={technicians.length}
          total={meta?.total || 0}
          fixedDepartment={!!orderDepartmentId}
        />

        {isSingleAssign && request?.status === 5 && (
          <Text fontSize="sm" color="fg.muted">
            {t("view.stays_on_hold")}
          </Text>
        )}

        {isTechniciansLoading ? (
          <SimpleGrid columns={{ base: 1, md: 2 }} gap={6}>
            {[Array(8)].map((_, i) => (
              <Skeleton key={i} h="200px" rounded="xl" />
            ))}
          </SimpleGrid>
        ) : technicians.length > 0 ? (
          <TechnicianGrid
            technicians={technicians}
            selectedId={selectedTechnician?.id || null}
            currentId={isSingleAssign ? request?.assigned_to_user?.id : undefined}
            onSelect={setSelectedTechnician}
          />
        ) : (
          <BaseEmptyState
            title={t("view.empty_technicians_title") || "No Technicians Found"}
            description={
              t("view.empty_technicians_desc") ||
              "Try adjusting your search or filters."
            }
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
            loading={isAssigning || isAssigningBulk}
            onClick={handleAssign}
            size="lg"
            px={10}>
            {t("view.assign_button") || "Assign to Technician"}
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
