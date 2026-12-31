import RecordHistory from "@/dashboard/activityLog/components/RecordHistory";
import TopBar from "@/core/components/layout/pages/Topbar";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import {
  Container,
  VStack,
  SimpleGrid,
  GridItem,
  Text,
  Box,
  Button,
  HStack,
  Badge,
  Icon,
  Spinner,
  Center,
} from "@chakra-ui/react";
import { FaExclamationTriangle, FaRedo } from "react-icons/fa";
import { useNavigate, useParams } from "react-router-dom";
import { useTranslation } from "react-i18next";
import { useGetPpmPlan, useRenewPpmPlan } from "../hooks/ppmsQueries";
import type { AssetsType } from "@/dashboard/assets/types/assets.types";
import type { PPMPlanType } from "../types/ppms.types";
import { LuArrowLeft } from "react-icons/lu";
import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import { keyboardClick } from "@/core/utils/a11y";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useEnumLabel } from "@/core/hooks/useEnumLabels";
import { formatDateTime } from "@/core/utils/dateTime";

const DetailItem = ({
  label,
  value,
  colSpan,
  props,
}: {
  label: string;
  value: string | React.ReactNode;
  colSpan?: { base: number; md: number };
  props?: React.ComponentProps<typeof Box>;
}) => (
  <GridItem colSpan={colSpan}>
    <VStack align="start" gap={1}>
      <Text fontSize="sm" fontWeight="medium">
        {label}
      </Text>
      <Box fontSize="sm" color="fg.muted" {...props}>
        {value}
      </Box>
    </VStack>
  </GridItem>
);



export default function PPMDetails() {
  const navigate = useNavigate();
  const { id } = useParams();
  const { t, i18n } = useTranslation("ppms");
  const enumLabel = useEnumLabel();
  const { t: tCore } = useTranslation();
  const { checkPermission } = usePermissions();
  const canEdit = checkPermission("ppm.create_plan");
  const currentLang = i18n.language as "en" | "ar";

  const { data: ppmData, isLoading, error } = useGetPpmPlan(id!);
  const ppm = (ppmData as any)?.data?.data as PPMPlanType | undefined;

  const { mutate: renewPlan, isPending: isRenewing } = useRenewPpmPlan();

  const handleRenew = () => {
    if (!id) return;
    renewPlan(id);
  };

  if (isLoading) {
    return (
      <Center h="50vh">
        <Spinner size="xl" />
      </Center>
    );
  }

  if (error || !ppm) {
    // P1-32: a plan in a department or site the user doesn't work in says so.
    return <LoadErrorState error={error} record="ppm_plan" onBack={() => navigate(-1)} />;
  }

  const primaryChecklist = ppm.checklists?.[0];

  return (
    <Container fluid>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={ppm.name[currentLang] || ppm.name.en}
          description={t("header.description")}>
          <HStack>
            <Button variant="outline" onClick={() => navigate("/ppms")}>
              <Icon as={LuArrowLeft} className="rtl-flip" />
              {t("actions.back_to_plans")}
            </Button>

            {canEdit && (
              <Button onClick={() => navigate(`/ppms/edit/${ppm?.id}`)}>
                {t("actions.edit_plan")}
              </Button>
            )}
          </HStack>
        </TopBar>

        <SimpleGrid columns={{ base: 1, lg: 3 }} gap={6}>
          {/* Side 1: 2 Columns */}
          <GridItem colSpan={{ base: 1, lg: 2 }}>
            <VStack align="stretch" gap={6}>
              {/* PPM Plan Details */}
              <BaseCard title={t("form.basic_info")} overflow="hidden">
                <SimpleGrid columns={{ base: 1, md: 2 }} gap={6}>
                  <DetailItem
                    label={t("table.plan_number")}
                    value={ppm.plan_number || "- - -"}
                  />
                  <DetailItem
                    label={t("table.plan_name")}
                    value={ppm.name[currentLang] || ppm.name.en}
                  />
                  <DetailItem
                    props={{ maxW: "80%", whiteSpace: "pre-wrap" }}
                    label={t("form.description")}
                    value={
                      ppm.description?.[currentLang] ||
                      ppm.description?.en ||
                      "- - -"
                    }
                    colSpan={
                      ppm.description ? { base: 1, md: 2 } : { base: 1, md: 1 }
                    }
                  />
                  <DetailItem
                    label={t("form.service_class")}
                    value={ppm.service_class_label || "- - -"}
                    colSpan={
                      ppm.service_class_label
                        ? { base: 1, md: 2 }
                        : { base: 1, md: 1 }
                    }
                  />
                  <DetailItem
                    label={t("table.frequency")}
                    value={
                      <Badge variant="outline">
                        {t(`frequencies.${ppm.frequency}`, { defaultValue: enumLabel("frequency", ppm.frequency) })}
                      </Badge>
                    }
                  />
                  <DetailItem
                    label={t("table.status")}
                    value={
                      <Badge
                        colorPalette={
                          ppm.status === 1
                            ? "green"
                            : ppm.status === 2
                              ? "orange"
                              : "gray"
                        }>
                        {enumLabel("ppm_plan_status", ppm.status, "- - -")}
                      </Badge>
                    }
                  />
                  <DetailItem
                    label={t("table.site")}
                    value={
                      <VStack align="start" gap={0}>
                        <Text fontWeight="medium">
                          {ppm.site?.name[currentLang] || ppm.site?.name.en}
                        </Text>
                        <Text fontSize="xs" color="fg.muted">
                          {ppm.site?.client_name?.[currentLang] ||
                            ppm.site?.client_name?.en}
                        </Text>
                      </VStack>
                    }
                    colSpan={{ base: 1, md: 1 }}
                  />
                  <DetailItem
                    label={t("table.asset")}
                    value={
                      ppm.assets?.length ? (
                        <HStack
                          wrap="wrap"
                          gap={2}
                          maxWidth="500px"
                          maxHeight="200px"
                          overflowY="auto"
                          color="white"
                          pt="2">
                          {ppm.assets.map((a: AssetsType, index) => (
                            <Badge
                              key={index}
                              variant="outline"
                              colorPalette="blue"
                              padding={2}
                              _hover={{
                                backgroundColor: "blue.400",
                                color: "blue.50",
                                cursor: "pointer",
                              }}
                              {...keyboardClick} onClick={() => {
                                navigate(`/assets/${a.id}`);
                              }}>
                              <Text fontSize="sm">
                                {a.name[currentLang] || "- - -"}
                              </Text>
                            </Badge>
                          ))}
                        </HStack>
                      ) : (
                        "- - -"
                      )
                    }
                    colSpan={{ base: 1, md: 1 }}
                  />
                </SimpleGrid>
              </BaseCard>

              {/* Schedule & Duration */}
              <BaseCard title={t("form.schedule")}>
                <VStack align="stretch" gap={6} p={2}>
                  <SimpleGrid columns={{ base: 1, md: 3 }} gap={6}>
                    <DetailItem
                      label={t("form.start_date")}
                      value={ppm.start_date || formatDateTime(ppm.created_at, "YYYY-MM-DD")}
                    />
                    <DetailItem
                      label={t("details.created_by")}
                      value={ppm.created_by?.name || "- - -"}
                    />
                    <DetailItem
                      label={t("details.updated_by")}
                      value={ppm.updated_by?.name || "- - -"}
                    />
                    <DetailItem
                      label={t("form.estimated_duration")}
                      value={
                        primaryChecklist?.duration ||
                        (ppm.estimated_duration &&
                          `${ppm.estimated_duration} ${tCore("units.hours")}`) ||
                        "- - -"
                      }
                    />
                    <DetailItem
                      label={t("form.assign_due_days")}
                      value={
                        ppm.assign_due_days !== null &&
                        ppm.assign_due_days !== undefined
                          ? `${ppm.assign_due_days} ${t("form.days_unit")}`
                          : t("form.no_assign_limit")
                      }
                    />
                  </SimpleGrid>

                  {/* Success Alert / Renewal */}
                  {ppm.status === 3 && (
                    <Box
                      p={4}
                      borderRadius="lg"
                      bg="green.50"
                      border="1px solid"
                      borderColor="green.200">
                      <HStack
                        justify="space-between"
                        align="center"
                        wrap="wrap"
                        gap={4}>
                        <HStack gap={3}>
                          <VStack align="start" gap={0}>
                            <Text
                              fontWeight="bold"
                              fontSize="sm"
                              color="green.700">
                              {t("details.renewal_available")}
                            </Text>
                            <Text fontSize="xs" color="green.800">
                              {t("details.renewal_description")}
                            </Text>
                          </VStack>
                        </HStack>
                        <Button
                          size="sm"
                          colorPalette="green"
                          variant="outline"
                          loading={isRenewing}
                          disabled={isRenewing}
                          onClick={handleRenew}>
                          <FaRedo /> {t("actions.renew") || "Renew"}
                        </Button>
                      </HStack>
                    </Box>
                  )}

                  <SimpleGrid columns={{ base: 1, md: 2 }} gap={6}>
                    <DetailItem
                      label={t("table.next_due")}
                      value={ppm.next_due || "- - -"}
                    />
                    <DetailItem
                      label={t("table.last_completed")}
                      value={ppm.last_completed || "- - -"}
                    />
                  </SimpleGrid>
                </VStack>
              </BaseCard>

              {/* PPM Checklists */}
              <BaseCard
                title={`${t("nav.checklists") || "- - -"} (${ppm.checklists_count || 0})`}>
                <VStack align="stretch" gap={3}>
                  {ppm.checklists?.length ? (
                    <VStack align="stretch" gap={3}>
                      {ppm.checklists.map((checklist) => (
                        <Box
                          key={checklist.id}
                          p={4}
                          borderRadius="lg"
                          border="1px solid"
                          borderColor="border.muted"
                          _hover={{ borderColor: "blue.500", bg: "bg.muted" }}
                          transition="all 0.2s"
                          as="button"
                          onClick={() => {
                            navigate(`/ppms/checklist/${checklist.id}`);
                          }}>
                          <HStack
                            justify="space-between"
                            align="center"
                            wrap="wrap"
                            gap={4}>
                            <VStack align="start" gap={1} flex={1}>
                              <HStack gap={3}>
                                <Text fontSize="md" fontWeight="bold">
                                  {checklist.name[currentLang] ||
                                    checklist.name.en}
                                </Text>
                                <Badge size="xs" colorPalette="blue">
                                  {checklist.tasks_count || "- - -"}
                                </Badge>
                              </HStack>
                              {checklist.category && (
                                <Text fontSize="xs" color="fg.muted">
                                  {checklist.category.name[currentLang]}
                                </Text>
                              )}
                            </VStack>
                            <HStack gap={6} align="center">
                              <Text fontSize="xs" color="fg.muted">
                                {checklist.duration || ""}
                              </Text>
                            </HStack>
                          </HStack>
                        </Box>
                      ))}
                    </VStack>
                  ) : (
                    <Text fontSize="sm" color="fg.muted" py={4}>
                      {t("details.no_checklists")}
                    </Text>
                  )}
                </VStack>
              </BaseCard>
              <RecordHistory record="PpmPlan" id={ppm.id} />
            </VStack>
          </GridItem>

          {/* Side 2: 1 Column */}
          <GridItem colSpan={1}>
            <VStack align="stretch" gap={6}>


              {/* Warning Card */}
              {ppm.next_due && (
                <Box 
                  p={4}
                  borderRadius="lg"
                  bg="orange.100"
                  border="1px solid"
                  borderColor="orange.200">
                  <HStack gap={3} align="start">
                    <Icon color="orange.600" mt={1}>
                      <FaExclamationTriangle />
                    </Icon>
                    <VStack align="start" gap={1}>
                      <Text fontWeight="bold" color="orange.700">
                        {t("details.next_execution_due_soon")}
                      </Text>
                      <Text fontSize="sm" color="orange.800">
                        {t("details.scheduled_message", { date: ppm.next_due })}
                      </Text>
                    </VStack>
                  </HStack>
                </Box>
              )}
            </VStack>
          </GridItem>
        </SimpleGrid>
      </VStack>
    </Container>
  );
}
