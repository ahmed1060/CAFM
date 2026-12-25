import TopBar from "@/core/components/layout/pages/Topbar";
import {
  Badge,
  Box,
  Button,
  Center,
  Container,
  HStack,
  Icon,
  SimpleGrid,
  Text,
  VStack,
} from "@chakra-ui/react";
import BaseTable, {
  type ColumnProps,
} from "@/core/components/ui/tables/BaseTable";
import { useMemo } from "react";
import { useNavigate } from "react-router";
import { useTranslation } from "react-i18next";
import { LuArrowRight, LuCheck, LuKeyRound, LuLock } from "react-icons/lu";
import { useGetRoles } from "../hooks/rolesQueries";
import type { Role } from "../types/roles.types";
import { usePermissions } from "@/core/hooks/usePermissions";
import BasicCard from "@/core/components/ui/cards/BasicCard";

const humanize = (value: string) => {
  const text = value.replace(/_/g, " ");
  return text.charAt(0).toUpperCase() + text.slice(1);
};

export default function RolesPage() {
  const { t } = useTranslation("roles");
  const navigate = useNavigate();
  const { checkPermission } = usePermissions();
  const { data, isFetching, isError, refetch } = useGetRoles();
  const roles = (data?.data?.data ?? []) as Role[];

  // Summary figures come straight from the roles response.
  const stats = useMemo(() => {
    const syncEnabled = roles.filter((r) => r.can_sync_permissions).length;
    const guards = Array.from(new Set(roles.map((r) => r.guard_name)));
    return {
      total: roles.length,
      guards: guards.join(", ") || "-",
      syncEnabled,
      locked: roles.length - syncEnabled,
    };
  }, [roles]);

  const canAssign = checkPermission("roles.assign_permissions");

  const columns: ColumnProps<Role>[] = useMemo(
    () => [
      {
        id: "name",
        name: t("table.name"),
        render: (role) => (
          <HStack gap={3}>
            <Center
              boxSize={10}
              borderRadius="lg"
              bg="colorPalette.subtle"
              color="colorPalette.fg"
              flexShrink={0}>
              <Icon as={LuKeyRound} boxSize={5} />
            </Center>
            <VStack align="start" gap={0}>
              <Text fontWeight="semibold" textTransform={"capitalize"}>
                {t(`names.${role.name}`, { defaultValue: humanize(role.name) })}
              </Text>
              <Text fontFamily="mono" fontSize="xs" color="fg.muted">
                {role.name}
              </Text>
            </VStack>
          </HStack>
        ),
      },
      {
        id: "guard",
        name: t("table.guard_name"),
        render: (role) => (
          <Badge
            variant="outline"
            fontFamily="mono"
            size="sm"
            textTransform={"uppercase"}>
            {role.guard_name}
          </Badge>
        ),
      },
      {
        id: "sync",
        name: t("table.can_sync_permissions"),
        render: (role) => (
          <Badge
            variant="subtle"
            size="md"
            colorPalette={role.can_sync_permissions ? "green" : "orange"}>
            <Icon as={role.can_sync_permissions ? LuCheck : LuLock} />
            {role.can_sync_permissions ? t("sync.yes") : t("sync.no")}
          </Badge>
        ),
      },
      {
        id: "actions",
        name: t("table.actions"),
        render: (role) => (
          <HStack justify="center">
            {canAssign && role.can_sync_permissions ? (
              <Button
                size="sm"
                colorPalette="blue"
                onClick={() =>
                  navigate(`/roles/${role.id}/permissions`, {
                    state: { roleName: role.name },
                  })
                }>
                {t("actions.assign_permissions")}
                <Icon as={LuArrowRight} className="rtl-flip" />
              </Button>
            ) : (
              <HStack gap={1} color="fg.muted">
                {!role.can_sync_permissions && <Icon as={LuLock} boxSize={4} />}
                <Text fontSize="sm">
                  {role.can_sync_permissions
                    ? t("actions.none")
                    : t("actions.assign_disabled")}
                </Text>
              </HStack>
            )}
          </HStack>
        ),
      },
    ],
    [t, navigate, canAssign],
  );

  return (
    <Container maxW="container.xl">
      <VStack gap={6} align="stretch">
        <TopBar
          title={t("header.title")}
          description={t("header.description")}
          props={{ flexDirection: { base: "column", md: "row" } }}
        />

        <SimpleGrid columns={{ base: 1, sm: 2, lg: 3 }} gap={4}>
          <BasicCard
            icon={<LuKeyRound />}
            title={t("stats.total")}
            value={String(stats.total)}
            iconBg="blue.subtle"
            iconColor="blue.fg"
          />
          <BasicCard
            icon={<LuKeyRound />}
            title={t("stats.guard")}
            value={String(stats.guards)}
            iconBg="purple.subtle"
            iconColor="purple.fg"
          />

          <BasicCard
            icon={<LuKeyRound />}
            title={t("stats.sync_enabled")}
            value={String(`${stats.syncEnabled} / ${stats.total}`)}
            iconBg="green.subtle"
            iconColor="green.fg"
          />
        </SimpleGrid>

        <Box
          w="full"
          bg="bg.panel"
          p="0px 10px 20px 10px"
          borderRadius="xl"
          overflow="hidden">
          <BaseTable<Role>
            length={0}
            pageSize={0}
            page={0}
            onPageChange={() => {}}
            hidePagination={true}
            columns={columns}
            items={roles}
            isLoading={isFetching}
            isError={isError}
            onRetry={() => refetch()}
            hideSearch
          />
        </Box>
      </VStack>
    </Container>
  );
}
