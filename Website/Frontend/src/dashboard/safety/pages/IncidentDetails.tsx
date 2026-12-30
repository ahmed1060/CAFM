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
  Icon,
  Separator,
  Image,
} from "@chakra-ui/react";
import { useTranslation } from "react-i18next";
import { useParams, Link, useNavigate } from "react-router-dom";
import { useGetIncidentDetails } from "../hooks/safetyQueries";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import BaseCard from "@/core/components/ui/cards/BaseCard";
import TopBar from "@/core/components/layout/pages/Topbar";
import {
  LuMapPin,
  LuClock,
  LuUser,
  LuFileText,
  LuImage,
  LuShieldAlert,
  LuUsers,
  LuCheck,
  LuPencil,
  LuBuilding2,
  LuCog,
} from "react-icons/lu";
import {
  severityMap,
  statusMap,
  classificationMap,
  incidentTypeKey,
} from "../utils/saftey.constants";
import { usePermissions } from "@/core/hooks/usePermissions";
import { useEnumLabel } from "@/core/hooks/useEnumLabels";
import { serverClock } from "@/core/utils/dateTime";

export default function IncidentDetails() {
  const { checkPermission } = usePermissions();
  const { id } = useParams<{ id: string }>();
  const { t, i18n } = useTranslation("safety");
  const enumLabel = useEnumLabel();
  const { data, isLoading } = useGetIncidentDetails(id!);
  const incident = data?.data?.data;
  const currentLang = i18n.language === "ar" ? "ar" : "en";
  const navigate = useNavigate();

  if (isLoading) return <BaseLoader />;
  if (!incident) return <Text>{t("incidents.not_found")}</Text>;

  const typeKey = incidentTypeKey(incident.type);
  const nameOf = (item?: { name: { en: string; ar?: string } } | null) =>
    item?.name?.[currentLang] || item?.name?.en || "";
  const place = [nameOf(incident.building), nameOf(incident.floor)].filter(Boolean).join(" / ");
  const { date, time } = serverClock(incident.occurred_at);

  return (
    <Container fluid pb={10}>
      <VStack alignItems="stretch" gap={6}>
        {/* Top Bar */}
        <TopBar
          title={incident.incident_number}
          description={incident.title}
          props={{ flexDirection: { base: "column", md: "row" } }}>
          <HStack gap={4}>
            <Button variant="outline" onClick={() => navigate(-1)}>
              {t("report_incident.actions.cancel")}
            </Button>
            {checkPermission("incidents.edit") && (
              <Button asChild colorPalette="blue"><Link to={`/safety/incidents/edit/${incident.id}`}>
                  <LuPencil /> {t("edit_incident.title")}
                </Link></Button>
            )}
          </HStack>
        </TopBar>

        <SimpleGrid columns={{ base: 1, lg: 3 }} gap={6}>
          {/* Main Info Column */}
          <GridItem colSpan={{ base: 1, lg: 2 }}>
            <VStack gap={6} align="stretch">
              <BaseCard
                title={
                  <HStack>
                    <Icon as={LuFileText} color="brand.700" />
                    <Text>{t("report_incident.sections.details")}</Text>
                  </HStack>
                }>
                <VStack align="stretch" gap={4} py={2}>
                  <Box>
                    <Text
                      fontSize="sm"
                      color="gray.500"
                      fontWeight="bold"
                      mb={1}
                      textTransform="capitalize">
                      {t("report_incident.fields.description")}
                    </Text>
                    <Text fontSize="md">{incident.description}</Text>
                  </Box>

                  <Separator />

                  <Box>
                    <Text
                      fontSize="sm"
                      color="gray.500"
                      fontWeight="bold"
                      mb={2}
                      textTransform="capitalize">
                      {t("report_incident.sections.action_taken")}
                    </Text>
                    <HStack align="start" gap={3}>
                      {incident.immediate_actions_taken ? (
                        <>
                          <Icon as={LuCheck} color="green.500" mt={1} />
                          <Text fontSize="md">
                            {incident.immediate_actions_taken}
                          </Text>
                        </>
                      ) : (
                        <Text fontSize="md">- - -</Text>
                      )}
                    </HStack>
                  </Box>

                  <Separator />

                  <Box>
                    <Text
                      fontSize="sm"
                      color="gray.500"
                      fontWeight="bold"
                      mb={3}
                      textTransform="capitalize">
                      {t("report_incident.sections.factors")}
                    </Text>
                    <HStack flexWrap="wrap" gap={2}>
                      {incident.contributing_factors?.map((factor) => (
                        <Badge
                          key={factor}
                          variant="subtle"
                          colorPalette="orange"
                          px={3}
                          py={1}
                          borderRadius="full">
                          {t(
                            `report_incident.factors.${factor.toLowerCase().replace(/\s+/g, "_")}`,
                          ) || factor}
                        </Badge>
                      ))}
                    </HStack>
                  </Box>

                  {incident.additional_comments && (
                    <>
                      <Separator />
                      <Box>
                        <Text
                          fontSize="sm"
                          color="gray.500"
                          fontWeight="bold"
                          mb={1}
                          textTransform="capitalize">
                          {t("report_incident.sections.comments")}
                        </Text>
                        <Text fontSize="md">
                          {incident.additional_comments}
                        </Text>
                      </Box>
                    </>
                  )}
                </VStack>
              </BaseCard>

              <BaseCard
                title={
                  <HStack>
                    <Icon as={LuImage} color="brand.700" />
                    <Text>{t("report_incident.sections.evidence")}</Text>
                  </HStack>
                }>
                {incident.media && incident.media.length > 0 ? (
                  <SimpleGrid
                    columns={{ base: 2, md: 3, lg: 4 }}
                    gap={4}
                    py={2}>
                    {incident.media.map((item: any, index: number) => (
                      <Box
                        key={index}
                        borderRadius="md"
                        overflow="hidden"
                        border="1px solid"
                        borderColor="gray.200"
                        aspectRatio="1/1">
                        <Image
                          src={item.file_url}
                          alt={`Evidence  ${item.file_name}`}
                          objectFit="cover"
                          w="full"
                          h="full"
                        />
                      </Box>
                    ))}
                  </SimpleGrid>
                ) : (
                  <Box py={8} textAlign="center" color="gray.500">
                    <LuImage size={40} style={{ margin: "0 auto 12px" }} />
                    <Text fontSize="sm">
                      {t("report_incident.placeholders.no_evidence") ||
                        "No evidence material uploaded"}
                    </Text>
                  </Box>
                )}
              </BaseCard>
            </VStack>
          </GridItem>

          {/* Sidebar Info Column */}
          <GridItem>
            <VStack gap={6} align="stretch">
              {/* Status & Severity Card */}
              <BaseCard>
                <VStack align="stretch" gap={4}>
                  <HStack justifyContent="space-between">
                    <VStack align="start" gap={0}>
                      <Text
                        fontSize="sm"
                        color="gray.500"
                        fontWeight="bold"
                        textTransform="capitalize">
                        {t("incidents.table.status")}
                      </Text>
                      <Badge
                        colorPalette={
                          statusMap[incident.status]?.color || "gray"
                        }
                        size="lg"
                        px={3}
                        py={1}>
                        {enumLabel("incident_status", incident.status)}
                      </Badge>
                    </VStack>
                    <VStack align="end" gap={0}>
                      <Text
                        fontSize="sm"
                        color="gray.500"
                        fontWeight="bold"
                        textTransform="capitalize">
                        {t("incidents.table.severity")}
                      </Text>
                      <Badge
                        colorPalette={
                          severityMap[incident.severity]?.color || "gray"
                        }
                        size="lg"
                        px={3}
                        py={1}>
                        {enumLabel("incident_severity", incident.severity)}
                      </Badge>
                    </VStack>
                  </HStack>
                  <Box>
                    <Text
                      fontSize="sm"
                      color="gray.500"
                      fontWeight="bold"
                      textTransform="capitalize"
                      mb={1}>
                      {t("report_incident.fields.type")}
                    </Text>
                    <Text fontWeight="medium">{typeKey ? t(typeKey) : enumLabel("incident_type", incident.type, incident.type)}</Text>
                  </Box>
                  <Box>
                    <Text
                      fontSize="sm"
                      color="gray.500"
                      fontWeight="bold"
                      textTransform="capitalize"
                      mb={1}>
                      {t("incidents.table.classification")}
                    </Text>
                    <HStack>
                      <Icon
                        as={LuShieldAlert}
                        color={
                          classificationMap[incident.classification]?.color +
                          ".500"
                        }
                      />
                      <Text fontWeight="medium">
                        {enumLabel("incident_classification", incident.classification)}
                      </Text>
                    </HStack>
                  </Box>
                </VStack>
              </BaseCard>

              {/* Location & Time Card */}
              <BaseCard title={t("report_incident.sections.location_time")}>
                <VStack align="stretch" gap={4} py={2}>
                  <HStack
                    gap={3}
                    {...(incident.site?.id && {
                      as: "button" as const,
                      cursor: "pointer",
                      onClick: () => navigate(`/sites/${incident.site.id}`),
                    })}
                    py={2}
                    ps={1}
                    rounded={"md"}
                    _hover={{ backgroundColor: "gray.50" }}>
                    <Icon as={LuMapPin} color="brand.700" size="md" />
                    <VStack align="start" gap={0}>
                      <Text fontSize="sm" color="gray.500">
                        {t("report_incident.fields.site")}
                      </Text>
                      <Text fontWeight="medium">
                        {incident.site?.name?.[currentLang] || "-"}
                      </Text>
                    </VStack>
                  </HStack>

                  <HStack gap={3}>
                    <Icon as={LuMapPin} color="brand.700" size="sm" />
                    <VStack align="start" gap={0}>
                      <Text fontSize="sm" color="gray.500">
                        {t("report_incident.fields.location")}
                      </Text>
                      <Text fontWeight="medium">
                        {incident.specific_location || "-"}
                      </Text>
                    </VStack>
                  </HStack>

                  {place && (
                    <HStack gap={3}>
                      <Icon as={LuBuilding2} color="brand.700" />
                      <VStack align="start" gap={0}>
                        <Text fontSize="sm" color="gray.500">
                          {t(
                            incident.floor
                              ? "report_incident.fields.building_floor"
                              : "report_incident.fields.building",
                          )}
                        </Text>
                        <Text fontWeight="medium">{place}</Text>
                      </VStack>
                    </HStack>
                  )}

                  {incident.asset && (
                    <HStack gap={3}>
                      <Icon as={LuCog} color="brand.700" />
                      <VStack align="start" gap={0}>
                        <Text fontSize="sm" color="gray.500">
                          {t("report_incident.fields.machine")}
                        </Text>
                        <Text fontWeight="medium">
                          {nameOf(incident.asset)} ⟶ {incident.asset.serial_number}
                        </Text>
                      </VStack>
                    </HStack>
                  )}

                  <HStack gap={3}>
                    <Icon as={LuClock} color="brand.700" />
                    <VStack align="start" gap={0}>
                      <Text fontSize="sm" color="gray.500">
                        {t("report_incident.fields.date")}
                      </Text>
                      <Text fontWeight="medium">
                        {date} | {time}
                      </Text>
                    </VStack>
                  </HStack>
                </VStack>
              </BaseCard>

              {/* People Involved Card */}
              <BaseCard title={t("report_incident.sections.people")}>
                <VStack align="stretch" gap={4} py={2}>
                  <Box>
                    <HStack mb={2}>
                      <Icon as={LuUsers} color="brand.700" />
                      <Text
                        fontSize="sm"
                        color="gray.500"
                        fontWeight="bold"
                        textTransform="capitalize">
                        {t("report_incident.fields.injured")}
                      </Text>
                    </HStack>
                    <HStack flexWrap="wrap" gap={2}>
                      {incident.injured_affected_persons?.length > 0 ? (
                        incident.injured_affected_persons.map((p) => (
                          <Badge key={p} variant="outline" colorPalette="red">
                            {p}
                          </Badge>
                        ))
                      ) : (
                        <Text fontSize="sm" color="gray.500">
                          {"- - -"}
                        </Text>
                      )}
                    </HStack>
                  </Box>

                  <Box>
                    <HStack mb={2}>
                      <Icon as={LuUsers} color="gray.500" />
                      <Text
                        fontSize="sm"
                        color="gray.500"
                        fontWeight="bold"
                        textTransform="capitalize">
                        {t("report_incident.fields.witnesses")}
                      </Text>
                    </HStack>
                    <HStack flexWrap="wrap" gap={2}>
                      {incident.witnesses?.length > 0 ? (
                        incident.witnesses.map((p) => (
                          <Badge key={p} variant="outline" colorPalette="gray">
                            {p}
                          </Badge>
                        ))
                      ) : (
                        <Text fontSize="sm" color="gray.500">
                          {"- - -"}
                        </Text>
                      )}
                    </HStack>
                  </Box>
                </VStack>
              </BaseCard>

              {/* Reporter Info */}
              <BaseCard title={t("incidents.table.reported_by")}>
                <HStack gap={3} py={2}>
                  <Icon
                    as={LuUser}
                    color="brand.700"
                    boxSize={8}
                    p={1}
                    bg="brand.50"
                    borderRadius="full"
                  />
                  <VStack
                    align="start"
                    gap={0}
                    textOverflow="ellipsis"
                    overflow="hidden">
                    <Text fontWeight="bold">
                      {incident.reported_by?.full_name}
                    </Text>
                    <Text fontSize="sm" color="gray.500">
                      {incident.reported_by?.email}
                    </Text>
                  </VStack>
                </HStack>
              </BaseCard>
            </VStack>
          </GridItem>
        </SimpleGrid>
      </VStack>
    </Container>
  );
}
