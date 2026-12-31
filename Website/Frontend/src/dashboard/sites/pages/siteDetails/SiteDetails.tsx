import LoadErrorState from "@/core/components/ui/emptyStats/LoadErrorState";
import {
  Badge,
  Box,
  Button,
  Center,
  Heading,
  HStack,
  Icon,
  Text,
  VStack,
} from "@chakra-ui/react";
import { LuArrowLeft, LuBuilding2 } from "react-icons/lu";
import { NavLink, Outlet, useNavigate, useParams } from "react-router";
import { useTranslation } from "react-i18next";
import { useGetSiteDetails } from "../../hooks/sitesQueries";
import { siteTypeOptions } from "../../utils/sites.constants";
import BaseLoader from "@/core/components/ui/loaders/BaseLoader";
import { usePermissions } from "@/core/hooks/usePermissions";
import SiteOverview from "../../components/SiteOverview";

const links = [
  {
    to: "",
    label: "overview",
    permission: "companies.view_list" as const,
  },
  {
    to: "assets",
    label: "assets",
    permission: "assets.view_list" as const,
  },
  {
    to: "buildings-floors",
    label: "buildings_floors",
    permission: "sites.view_list" as const,
  },
  {
    to: "personal",
    label: "personal",
    permission: "users.view_list" as const,
  },
  {
    to: "open-ppms",
    label: "open_ppms",
    permission: "work_orders.view" as const,
  },
  {
    to: "ppm-plans",
    label: "ppm_plans",
    permission: "ppm.view_list" as const,
  },
  {
    to: "safety",
    label: "safety",
    minW: "200px",
    permission: "work_permits.view_list" as const,
  },
  {
    to: "settings",
    label: "settings",
    permission: "companies.configure_settings" as const,
  },
];

export default function SiteDetails() {
  const { checkPermission } = usePermissions();
  const { t, i18n } = useTranslation("sites");
  const currentLang = i18n.language as "en" | "ar";
  const navigate = useNavigate();
  const { id } = useParams();
  const { data, isLoading, error } = useGetSiteDetails(id!);
  const site = data?.data?.data;

  const filteredLinks = links.filter((link) => {
    if (!link.permission) return true;
    return checkPermission(link.permission);
  });

  if (isLoading) {
    return (
      <Center h="100vh">
        <BaseLoader size="xl" />
      </Center>
    );
  }
  if (error && !data) return <LoadErrorState error={error} onBack={() => navigate("/sites")} />;
  return (
    <>
      <VStack alignItems="stretch" bg="white" gap="4" p="4" pb="0" shadow="sm">
        <VStack alignItems="stretch">
          <Box>
            <Button variant="ghost" onClick={() => navigate("/sites")}>
              <LuArrowLeft className="rtl-flip" />
              {t("details.back_to_sites")}
            </Button>
          </Box>
          <HStack justifyContent="space-between">
            <VStack alignItems="stretch">
              <HStack>
                <Box bg="blue.100" color="blue.500" p="3" rounded="lg">
                  <Icon as={LuBuilding2} size="2xl" />
                </Box>
                <VStack alignItems="stretch" gap="0">
                  <Heading>{site?.name?.[currentLang]}</Heading>
                  <Text fontSize="sm" color="gray.500">
                    {site?.address?.[currentLang]}
                  </Text>
                  <HStack pt="2">
                    <Badge colorPalette={site?.status === 1 ? "green" : "red"}>
                      {site?.status === 1
                        ? t("status.active")
                        : t("status.inactive")}
                    </Badge>
                    <Badge>
                      {site?.site_type &&
                        t(
                          `type.${(
                            siteTypeOptions.find(
                              (opt: any) => opt.value == site?.site_type,
                            )?.label || ""
                          )
                            .toLowerCase()
                            .replace(" ", "_")}`,
                        )}
                    </Badge>
                  </HStack>
                </VStack>
              </HStack>
            </VStack>
          </HStack>
        </VStack>
        <SiteOverview site={site} isLoading={isLoading} />

        <HStack overflow="auto" justifyContent="space-between" gap="0">
          {filteredLinks.map((link) => (
            <NavLink
              to={link.to}
              end
              key={link.to}
              style={{ flex: 1, minWidth: link.minW || "auto" }}
            >
              {({ isActive }: { isActive: boolean }) => (
                <Text
                  fontSize="sm"
                  fontWeight="medium"
                  border={isActive ? "1px solid {colors.blue.500}" : "none"}
                  p="2"
                  textAlign="center"
                  whiteSpace="nowrap"
                >
                  {t(`details.tabs.${link.label}`)}
                </Text>
              )}
            </NavLink>
          ))}
        </HStack>
      </VStack>
      <Outlet />
    </>
  );
}
