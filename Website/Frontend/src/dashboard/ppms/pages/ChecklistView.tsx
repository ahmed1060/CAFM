import TopBar from "@/core/components/layout/pages/Topbar";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import {
  Badge,
  Box,
  Button,
  Center,
  Container,
  Flex,
  GridItem,
  Heading,
  HStack,
  Icon,
  SimpleGrid,
  Spinner,
  Text,
  VStack,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useNavigate, useParams } from "react-router-dom";
import { useGetChecklist } from "../hooks/ppmsQueries";
import { useGetTaskGroups } from "@/dashboard/settings/hooks/taskGroupsQueries";
import { LuArrowLeft, LuLayers, LuListChecks } from "react-icons/lu";
import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import { checklistSiteNames } from "../utils/checklistSites";
import { formatDateTime } from "@/core/utils/dateTime";
import { usePermissions } from "@/core/hooks/usePermissions";
import ChecklistFrequencies from "../components/ChecklistFrequencies";

const DetailItem = ({
  label,
  value,
  colSpan,
}: {
  label: string;
  value: string | React.ReactNode;
  colSpan?: { base: number; md: number };
}) => (
  <GridItem colSpan={colSpan}>
    <VStack align="start" gap={1}>
      <Text fontSize="sm" fontWeight="medium">
        {label}
      </Text>
      <Box fontSize="sm" color="fg.muted">
        {value}
      </Box>
    </VStack>
  </GridItem>
);

export default function ChecklistView() {
  const { id } = useParams();
  const navigate = useNavigate();
  const { t, i18n } = useTranslation("ppms");
  const { checkPermission } = usePermissions();
  const currentLang = i18n.language as "en" | "ar";

  const { data: checklistData, isLoading, error } = useGetChecklist(id!);
  const checklist = checklistData?.data?.data;
  const { data: taskGroups } = useGetTaskGroups();

  // Memoized by the React Compiler (a manual useMemo here made it skip the component).
  const groupedTasks = (() => {
    if (!checklist?.maintenance_tasks?.length)
      return { groups: [], ungrouped: [] };

    const groupsMap: Record<
      string,
      {
        id: string | number;
        name: string;
        order?: number;
        items: any[];
      }
    > = {};

    const ungrouped: any[] = [];

    checklist.maintenance_tasks.forEach((task: any) => {
      const gid = task.task_group_id ?? task.task_group?.id;
      if (gid) {
        if (!groupsMap[String(gid)]) {
          const matched = taskGroups?.find((g) => String(g.id) === String(gid));
          const grp = task.task_group || matched;
          const groupName =
            grp?.name?.[currentLang] ||
            grp?.name?.en ||
            grp?.name?.ar ||
            `${t("tasks.task_group", { defaultValue: "Group" })} #${grp?.order ?? gid}`;

          groupsMap[String(gid)] = {
            id: gid,
            name: groupName,
            order: grp?.order ?? 999,
            items: [],
          };
        }
        groupsMap[String(gid)].items.push(task);
      } else {
        ungrouped.push(task);
      }
    });

    const sortedGroups = Object.values(groupsMap).sort(
      (a, b) => (a.order ?? 0) - (b.order ?? 0),
    );

    return {
      groups: sortedGroups,
      ungrouped,
    };
  })();

  if (isLoading) {
    return (
      <Center h="50vh">
        <Spinner size="xl" />
      </Center>
    );
  }

  if (error || !checklist) {
    return (
      <LoadErrorState
        error={error}
        record="checklist"
        onBack={() => navigate("/ppms/checklist")}
      />
    );
  }

  const siteNames = checklistSiteNames(checklist.sites, currentLang);

  return (
    <Container fluid>
      <VStack alignItems="stretch" gap={6}>
        <TopBar
          title={checklist.name[currentLang] || checklist.name.en}
          description={t("checklist_view_header.description")}>
          <HStack gap={{ base: 2, md: 4 }} flexWrap="wrap">
            <Button
              variant="outline"
              onClick={() => navigate("/ppms/checklist")}>
              <Icon as={LuArrowLeft} className="rtl-flip" />
              {t("actions.back_to_checklists")}
            </Button>
            {checkPermission("ppm.create_plan") && (
              <Button
                onClick={() => navigate(`/ppms/checklist/edit/${checklist?.id}`)}>
                {t("actions.edit_checklist")}
              </Button>
            )}
          </HStack>
        </TopBar>
        {/* Import & export csv Files */}
        {/* <HStack justify="flex-start" w="full">
          <ImportMaintenanceTasksModal checklistId={checklist.id} siteId={checklist.sites?.[0]?.id} />
        </HStack> */}

        <VStack gap={4} alignItems="stretch">
          {/* Basic Info Section */}
          <BaseCard title={t("form.basic_info")}>
            <SimpleGrid columns={{ base: 1, md: 2 }} gap={6} pt={4}>
              <DetailItem label={t("form.name_en")} value={checklist.name.en} />
              <DetailItem label={t("form.name_ar")} value={checklist.name.ar} />
              <DetailItem
                label={t("view.description")}
                value={checklist.description || "- - - "}
                colSpan={{ base: 1, md: 2 }}
              />
              <DetailItem
                label={t("checklist_table.frequency")}
                value={
                  <ChecklistFrequencies frequencies={checklist.frequencies} />
                }
              />
              <DetailItem
                label={t("form.estimated_duration")}
                value={checklist.duration}
              />
              <DetailItem
                label={t("assign_assets.sites")}
                colSpan={{ base: 1, md: 2 }}
                value={
                  siteNames.length > 0 ? (
                    <HStack wrap="wrap" gap={2}>
                      {siteNames.map((name) => (
                        <Badge key={name} variant="outline">
                          {name}
                        </Badge>
                      ))}
                    </HStack>
                  ) : (
                    "- - - "
                  )
                }
              />
              {checklist.ppm_plan_id && (
                <DetailItem
                  label={t("ppm_plan_id")}
                  value={checklist.ppm_plan_id}
                />
              )}
            </SimpleGrid>
          </BaseCard>

          {/* Assign to Assets Section */}
          <BaseCard title={t("assign_assets.title")}>
            {!checklist.asset_id ? (
              <SimpleGrid columns={{ base: 1, md: 3 }} gap={6} pt={4}>
                <DetailItem
                  label={t("assign_assets.category")}
                  value={
                    <HStack>
                      <Text>
                        {checklist.category?.name[currentLang] || "- - - "}
                      </Text>
                      {checklist.category?.code && (
                        <Badge size="xs" variant="outline">
                          {checklist.category.code}
                        </Badge>
                      )}
                    </HStack>
                  }
                />
                <DetailItem
                  label={t("checklist_table.asset_type")}
                  value={checklist.asset_type?.name?.[currentLang] || "- - - "}
                />
              </SimpleGrid>
            ) : (
              <SimpleGrid columns={{ base: 1, md: 3 }} gap={6} pt={4}>
                <DetailItem
                  label={t("checklist_table.asset_name")}
                  value={checklist.asset?.name?.[currentLang] || "- - - "}
                />
                <DetailItem
                  label={t("view.serial_number")}
                  value={checklist?.asset?.serial_number || "- - - "}
                />
              </SimpleGrid>
            )}
          </BaseCard>

          {/* Maintenance Tasks Section */}
          <BaseCard title={t("tasks.title")}>
            <VStack alignItems="stretch" gap={4} pt={4}>
              <HStack justify="space-between" align="center">
                <Heading size="sm">
                  {t("tasks.tasks_list")} (
                  {checklist.maintenance_tasks_count ||
                    checklist.maintenance_tasks?.length ||
                    0}
                  )
                </Heading>
              </HStack>

              {!checklist.maintenance_tasks?.length ? (
                <Text color="fg.muted" fontSize="sm">
                  {t("tasks.no_tasks_defined")}
                </Text>
              ) : groupedTasks.groups.length > 0 ? (
                <VStack alignItems="stretch" gap={5}>
                  {groupedTasks.groups.map((group) => (
                    <Box
                      key={group.id}
                      border="1px solid"
                      borderColor="gray.200"
                      rounded="lg"
                      overflow="hidden"
                      bg="white">
                      <HStack
                        justify="space-between"
                        p={3}
                        bg="gray.50"
                        borderBottom="1px solid"
                        borderColor="gray.200">
                        <HStack gap={2}>
                          <Flex
                            rounded="full"
                            bg="brand.100"
                            w="7"
                            h="7"
                            align="center"
                            justify="center">
                            <Icon as={LuLayers} size="xs" color="brand.700" />
                          </Flex>
                          <Text
                            fontWeight="semibold"
                            fontSize="sm"
                            color="gray.800">
                            {group.name}
                          </Text>
                          {group.order !== undefined && group.order !== 999 && (
                            <Badge
                              variant="subtle"
                              colorPalette="blue"
                              size="sm">
                              #{group.order}
                            </Badge>
                          )}
                          <Badge variant="outline" size="sm">
                            {group.items.length}{" "}
                            {t("tasks.tasks_list", { defaultValue: "tasks" })}
                          </Badge>
                        </HStack>
                      </HStack>

                      <VStack align="stretch" p={3} gap={2}>
                        {group.items.map((task: any, index: number) => (
                          <VStack
                            key={task.id || index}
                            alignItems="stretch"
                            gap="1"
                            p="3"
                            border="1px solid"
                            borderColor="gray.100"
                            rounded="md"
                            bg="gray.50">
                            <HStack justify="space-between">
                              <HStack gap={2}>
                                <Text
                                  fontWeight="medium"
                                  color="fg.muted"
                                  fontSize="sm">
                                  #{index + 1}
                                </Text>
                                <Text fontWeight="medium" fontSize="sm">
                                  {task.name?.[currentLang] ||
                                    task.name?.en ||
                                    task.name}
                                </Text>
                              </HStack>
                              {task.required && (
                                <Badge colorPalette="red" size="sm">
                                  {t("tasks.required")}
                                </Badge>
                              )}
                            </HStack>
                            {task.description && (
                              <Text fontSize="xs" color="fg.muted">
                                {task.description}
                              </Text>
                            )}
                          </VStack>
                        ))}
                      </VStack>
                    </Box>
                  ))}

                  {groupedTasks.ungrouped.length > 0 && (
                    <Box
                      border="1px solid"
                      borderColor="gray.200"
                      rounded="lg"
                      overflow="hidden"
                      bg="white">
                      <HStack
                        justify="space-between"
                        p={3}
                        bg="gray.50"
                        borderBottom="1px solid"
                        borderColor="gray.200">
                        <HStack gap={2}>
                          <Flex
                            rounded="full"
                            bg="gray.200"
                            w="7"
                            h="7"
                            align="center"
                            justify="center">
                            <Icon
                              as={LuListChecks}
                              size="xs"
                              color="gray.600"
                            />
                          </Flex>
                          <Text
                            fontWeight="semibold"
                            fontSize="sm"
                            color="gray.800">
                            {t("tasks.ungrouped_tasks", {
                              defaultValue: "General / Ungrouped Tasks",
                            })}
                          </Text>
                          <Badge variant="outline" size="sm">
                            {groupedTasks.ungrouped.length}{" "}
                            {t("tasks.tasks_list", { defaultValue: "tasks" })}
                          </Badge>
                        </HStack>
                      </HStack>

                      <VStack align="stretch" p={3} gap={2}>
                        {groupedTasks.ungrouped.map(
                          (task: any, index: number) => (
                            <VStack
                              key={task.id || index}
                              alignItems="stretch"
                              gap="1"
                              p="3"
                              border="1px solid"
                              borderColor="gray.100"
                              rounded="md"
                              bg="gray.50">
                              <HStack justify="space-between">
                                <HStack gap={2}>
                                  <Text
                                    fontWeight="medium"
                                    color="fg.muted"
                                    fontSize="sm">
                                    #{index + 1}
                                  </Text>
                                  <Text fontWeight="medium" fontSize="sm">
                                    {task.name?.[currentLang] ||
                                      task.name?.en ||
                                      task.name}
                                  </Text>
                                </HStack>
                                {task.required && (
                                  <Badge colorPalette="red" size="sm">
                                    {t("tasks.required")}
                                  </Badge>
                                )}
                              </HStack>
                              {task.description && (
                                <Text fontSize="xs" color="fg.muted">
                                  {task.description}
                                </Text>
                              )}
                            </VStack>
                          ),
                        )}
                      </VStack>
                    </Box>
                  )}
                </VStack>
              ) : (
                <VStack align="stretch" gap={2}>
                  {checklist.maintenance_tasks.map(
                    (task: any, index: number) => (
                      <VStack
                        key={task.id || index}
                        alignItems="stretch"
                        gap="1"
                        p="3"
                        border="1px solid"
                        borderColor="border.muted"
                        rounded="lg">
                        <HStack justify="space-between">
                          <HStack gap={2}>
                            <Text
                              fontWeight="medium"
                              color="fg.muted"
                              fontSize="sm">
                              #{index + 1}
                            </Text>
                            <Text fontWeight="medium" fontSize="sm">
                              {task.name?.[currentLang] ||
                                task.name?.en ||
                                task.name}
                            </Text>
                          </HStack>
                          {task.required && (
                            <Badge colorPalette="red" size="sm">
                              {t("tasks.required")}
                            </Badge>
                          )}
                        </HStack>
                        {task.description && (
                          <Text fontSize="xs" color="fg.muted">
                            {task.description}
                          </Text>
                        )}
                      </VStack>
                    ),
                  )}
                </VStack>
              )}
            </VStack>
          </BaseCard>

          {/* Additional Info Section */}
          <BaseCard title={t("additional_info.title")}>
            <VStack alignItems="stretch" gap={6} pt={4}>
              <VStack align="start" gap={2}>
                <Text fontSize="sm" fontWeight="medium">
                  {t("additional_info.required_tools")}
                </Text>
                <HStack wrap="wrap" gap={2}>
                  {checklist.required_tools?.length ? (
                    checklist.required_tools.map((tool, i) => (
                      <Badge key={i} colorPalette="orange" variant="subtle">
                        {tool}
                      </Badge>
                    ))
                  ) : (
                    <Text fontSize="xs" color="fg.muted">
                      - - -
                    </Text>
                  )}
                </HStack>
              </VStack>
              <DetailItem
                label={t("additional_info.safety_notes")}
                value={checklist.safety_notes || "- - - "}
              />
            </VStack>
          </BaseCard>

          {/* Metadata Section */}
          <SimpleGrid columns={{ base: 1, md: 2 }} gap={4} py={2} px={1}>
            <Text fontSize="xs" color="fg.muted">
              {t("created_at")}: <bdi dir="ltr">{formatDateTime(checklist.created_at)}</bdi>
            </Text>
            <Text fontSize="xs" color="fg.muted" textAlign={{ md: "end" }}>
              {t("last_updated")}: <bdi dir="ltr">{formatDateTime(checklist.updated_at)}</bdi>
            </Text>
          </SimpleGrid>
        </VStack>
      </VStack>
    </Container>
  );
}
