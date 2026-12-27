import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import {
  Badge,
  Box,
  Button,
  Container,
  GridItem,
  HStack,
  SimpleGrid,
  Text,
  VStack,
} from "@chakra-ui/react";
import { LuBuilding, LuCalendar, LuShield, LuUser } from "react-icons/lu";
import CheckListItem from "../components/CheckListItem";
import PermitTypeBadge from "../components/PermitTypeBadge";
import { useTranslation } from "react-i18next";
import { useParams, Link, useNavigate } from "react-router-dom";
import { useGetWorkPermitDetails } from "../hooks/safetyQueries";
import { Heading as ChakraHeading } from "@chakra-ui/react";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { usePermissions } from "@/core/hooks/usePermissions";
import moment from "moment";
import { FaRegEdit } from "react-icons/fa";
import { keyboardClick } from "@/core/utils/a11y";

export default function WorkPermitDetails() {
  const { checkPermission } = usePermissions();
  const { id } = useParams();
  const { t, i18n } = useTranslation("safety");
  const { data, isLoading, error } = useGetWorkPermitDetails(id!);
  const workPermit = data?.data?.data;
  const navigate = useNavigate();

  const currentLang = i18n.language as "en" | "ar";

  const requiredTasks =
    workPermit?.tasks?.filter((task) => task.required) || [];
  const optionalTasks =
    workPermit?.tasks?.filter((task) => !task.required) || [];

  if (isLoading) return <BaseLoader />;
  if (error && !data) return <LoadErrorState error={error} onBack={() => navigate("/safety")} />;

  return (
    <Container>
      <VStack alignItems="stretch" gap="4" mt={4}>
        <HStack
          justifyContent="space-between"
          flexDirection={{ base: "column", md: "row" }}
          alignItems={{ base: "center", md: "start" }}>
          <VStack alignItems="start" gap="1" w="100%" overflow="hidden">
            <HStack gap="2">
              <Text fontSize="2xl" fontWeight="medium">
                {workPermit?.checklist_number}
              </Text>
              <PermitTypeBadge permit={workPermit} />
              {workPermit?.mandatory && (
                <Badge colorPalette="red" textTransform={"capitalize"}>
                  {t("work_permit.details.badges.mandatory")}
                </Badge>
              )}
            </HStack>
            <Text fontSize="xl" fontWeight="medium">
              {workPermit?.name || t("work_permit.details.title")}
            </Text>

            <Text
              fontSize="sm"
              color="gray.500"
              overflow="hidden"
              textOverflow="ellipsis"
              maxW="full"
              maxH="40px">
              {workPermit?.description || "N/A"}
            </Text>
          </VStack>
          <HStack>
            <Button variant="outline" onClick={() => navigate("/safety")}>
              {t("work_permit.details.actions.go_back", "Go Back")}
            </Button>
            <Box>
              {checkPermission("work_permits.edit") && (
                <Button asChild colorPalette="blue"><Link to={`/safety/work-permits/edit/${workPermit?.id}`}>
                    <FaRegEdit />{" "}
                    {t("work_permit.details.actions.edit_checklist")}
                  </Link></Button>
              )}
            </Box>
          </HStack>
        </HStack>
        <SimpleGrid columns={{ base: 1, md: 3 }} gap="4">
          <GridItem colSpan={{ base: 1, md: 2 }}>
            <VStack gap="4" alignItems="stretch">
              <BaseCard
                title={
                  <HStack>
                    <LuShield />{" "}
                    {t("work_permit.details.checklist_items.title")} (
                    {t("work_permit.details.checklist_items.total")}{" "}
                    {workPermit?.tasks?.length || 0})
                  </HStack>
                }>
                <VStack gap="4" alignItems="stretch" pt="4">
                  <ChakraHeading size="md">
                    {t("work_permit.details.checklist_items.required")}{" "}
                    <Badge colorPalette="red">{requiredTasks.length}</Badge>
                  </ChakraHeading>
                  {requiredTasks.map((task, index) => (
                    <CheckListItem
                      key={task.id}
                      number={index + 1}
                      name={task.name[currentLang]}
                      status={task.required ? "mandatory" : "optional"}
                      colorPalette="red"
                    />
                  ))}

                  <ChakraHeading size="md">
                    {t("work_permit.details.checklist_items.optional")}
                    <Badge ms={2}> {optionalTasks.length}</Badge>
                  </ChakraHeading>
                  {optionalTasks.map((task, index) => (
                    <CheckListItem
                      key={task.id}
                      number={requiredTasks.length + index + 1}
                      name={task.name[currentLang]}
                      status={
                        task.required
                          ? t("work_permit.details.checklist_items.mandatory")
                          : t("work_permit.details.checklist_items.optional")
                      }
                      colorPalette="gray"
                    />
                  ))}
                </VStack>
              </BaseCard>
              <BaseCard>
                <VStack alignItems="start">
                  <ChakraHeading>
                    {t("work_permit.details.linked_asset_categories")}
                  </ChakraHeading>
                  <HStack>
                    {workPermit?.linked_asset_categories?.length ? (
                      workPermit?.linked_asset_categories?.map((category) => (
                        <Badge key={category.id}>
                          {category.name[currentLang] || "- - -"}
                        </Badge>
                      ))
                    ) : (
                      <Text fontWeight="medium" color="gray.700">
                        {t("work_permit.details.no_linked_assets")}
                      </Text>
                    )}
                  </HStack>
                </VStack>
              </BaseCard>
            </VStack>
          </GridItem>

          {/* Side cards */}
          <GridItem>
            <VStack gap="4" alignItems="stretch">
              {/* Statistics Card */}
              <BaseCard title={t("work_permit.details.statistics.title")}>
                <VStack alignItems="stretch">
                  <VStack
                    alignItems="stretch"
                    borderBottom="1px solid {colors.gray.200}"
                    pb="2"
                    gap="1">
                    <HStack
                      justifyContent="space-between"
                      alignItems="center"
                      w="full">
                      <Text fontSize="xs" color="gray.500" fontWeight="medium">
                        {t("work_permit.details.statistics.linked_assets")}
                      </Text>
                      <Badge colorPalette="blue" size="sm">
                        {workPermit?.assets_count || 0}
                      </Badge>
                    </HStack>
                    <Text fontWeight="medium">
                      {workPermit?.assets?.length ? (
                        <HStack
                          wrap="wrap"
                          gap={2}
                          maxWidth="500px"
                          maxHeight="200px"
                          overflowY="auto"
                          color="white"
                          pt="2">
                          {workPermit?.assets?.map((asset, index) => (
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
                                navigate(`/assets/${asset.id}`);
                              }}>
                              <Text fontSize="sm">
                                {asset.name[currentLang] || "- - -"}
                              </Text>
                            </Badge>
                          ))}
                        </HStack>
                      ) : (
                        "- - -"
                      )}
                    </Text>
                  </VStack>
                  <VStack alignItems="stretch" pb="2" gap="1">
                    <HStack
                      justifyContent="space-between"
                      alignItems="center"
                      w="full">
                      <Text fontSize="xs" color="gray.500" fontWeight="medium">
                        {t("work_permit.details.statistics.linked_ppms")}
                      </Text>
                      <Badge colorPalette="green" size="sm">
                        {workPermit?.linked_ppms_count || 0}
                      </Badge>
                    </HStack>
                    <Text fontWeight="medium">
                      {workPermit?.linked_ppms?.length ? (
                        <HStack
                          wrap="wrap"
                          gap={2}
                          maxWidth="500px"
                          maxHeight="200px"
                          overflowY="auto"
                          color="white"
                          pt="2">
                          {workPermit?.linked_ppms?.map((ppm, index) => (
                            <Badge
                              key={index}
                              variant="outline"
                              colorPalette="green"
                              padding={2}
                              _hover={{
                                backgroundColor: "green.400",
                                color: "green.50",
                                cursor: "pointer",
                              }}
                              {...keyboardClick} onClick={() => {
                                navigate(`/ppms/${ppm.id}`);
                              }}>
                              <Text fontSize="sm">
                                {ppm.name[currentLang] || "- - -"}
                              </Text>
                            </Badge>
                          ))}
                        </HStack>
                      ) : (
                        "- - -"
                      )}
                    </Text>
                  </VStack>
                </VStack>
              </BaseCard>
              {/* Created by card */}
              <BaseCard title={t("work_permit.details.applicable_site")}>
                <VStack alignItems="stretch">
                  <HStack>
                    <LuBuilding />{" "}
                    <Text>
                      {workPermit?.site?.name[currentLang] || "- - -"}
                    </Text>
                  </HStack>
                </VStack>
              </BaseCard>
              {/* Metadata card */}
              <BaseCard title={t("work_permit.details.metadata.title")}>
                <VStack
                  alignItems="stretch"
                  borderBottom="1px solid {colors.gray.200}"
                  pb="2"
                  gap="1">
                  <Text fontSize="xs" color="gray.500" fontWeight="medium">
                    {t("work_permit.details.metadata.created_by")}
                  </Text>
                  <HStack>
                    <LuUser />
                    <Text fontWeight="medium">
                      {workPermit?.created_by || "- - -"}
                    </Text>
                  </HStack>
                </VStack>
                <VStack
                  alignItems="stretch"
                  borderBottom="1px solid {colors.gray.200}"
                  pb="2"
                  gap="1">
                  <Text fontSize="xs" color="gray.500" fontWeight="medium">
                    {t("work_permit.details.metadata.last_update")}
                  </Text>
                  <HStack>
                    <LuCalendar />
                    <Text fontWeight="medium">
                      {workPermit?.updated_at
                        ? moment(workPermit.updated_at).format(
                            "YYYY-MM-DD   , hh:mm a ",
                          )
                        : "-"}
                    </Text>
                  </HStack>
                </VStack>
              </BaseCard>
            </VStack>
          </GridItem>
        </SimpleGrid>
      </VStack>
    </Container>
  );
}
