import BaseCard from "@/core/components/ui/cards/BaseCard";
import {
  Box,
  Grid,
  GridItem,
  HStack,
  Icon,
  Text,
  VStack,
} from "@chakra-ui/react";
import { LuBuilding2 } from "react-icons/lu";
import { useMemo, useState, useEffect } from "react";
import { useTranslation } from "react-i18next";
import { useParams } from "react-router-dom";

// API Queries
import { useGetBuildings } from "@/dashboard/requests/hooks/requestsQueries";
import {
  useGetFloors,
  useGetUnitsByBuilding,
  useGetUnitsByFloor,
} from "@/dashboard/sites/hooks/sitesQueries";

// Table & Row Components
import BaseTable from "@/core/components/ui/tables/BaseTable";
import BuildingRow, { BuildingActions } from "./BuildingRow";
import FloorRow, { FloorActions } from "./FloorRow";
import UnitRow, { UnitActions } from "./UnitRow";

// Types
import type { BuildingType } from "@/dashboard/requests/types/requests.types";
import type { VirtualUnitType, FloorType } from "../../types/sites.types";
import { keyboardClick } from "@/core/utils/a11y";

type Lang = "en" | "ar";

export default function SiteHierarchy() {
  const { t, i18n } = useTranslation("sites");
  const lang = i18n.language as Lang;
  const { id: site_id } = useParams();

  // Selection States
  const [selectedBuildingId, setSelectedBuildingId] = useState<number | null>(
    null,
  );
  const [selectedFloorId, setSelectedFloorId] = useState<
    number | "none" | null
  >(null);

  // Search States
  const [buildingsSearch, setBuildingsSearch] = useState("");
  const [floorsSearch, setFloorsSearch] = useState("");
  const [unitsSearch, setUnitsSearch] = useState("");

  // Pagination States
  const [buildingsPage, setBuildingsPage] = useState(1);
  const [buildingsPageSize, setBuildingsPageSize] = useState(10);

  const [floorsPage, setFloorsPage] = useState(1);
  const [floorsPageSize, setFloorsPageSize] = useState(10);

  const [unitsPage, setUnitsPage] = useState(1);
  const [unitsPageSize, setUnitsPageSize] = useState(10);

  // 1. Fetch Buildings
  const { data: buildingsResponse, isLoading: isLoadingBuildings } =
    useGetBuildings({
      site_id: site_id,
      page: buildingsPage,
      per_page: buildingsPageSize,
      search_key: buildingsSearch || undefined,
    });
  const buildings =
    (buildingsResponse?.data?.data as unknown as BuildingType[]) || [];

  const buildingTotalCount = buildingsResponse?.data?.meta?.total || 0;

  // 2. Fetch Floors for selected building
  const { data: floorsResponse, isLoading: isLoadingFloors } = useGetFloors(
    selectedBuildingId ?? undefined,
    {
      page: floorsPage,
      per_page: floorsPageSize,
      search_key: floorsSearch || undefined,
    },
  );
  const floors = floorsResponse?.data?.data || [];
  const floorsTotalCount = floorsResponse?.data?.meta?.total || 0;

  // 3. Fetch all Units for the selected building (to support units without floors)
  const { data: buildingUnitsResponse } = useGetUnitsByBuilding(
    selectedBuildingId ?? undefined,
  );
  const buildingUnits = buildingUnitsResponse?.data?.data || [];

  const hasUnitsWithoutFloor = useMemo(() => {
    return buildingUnits.some((u: any) => !u.floor_id);
  }, [buildingUnits]);

  // 4. Fetch units for selected floor
  const { data: floorUnitsResponse, isLoading: isLoadingFloorUnits } =
    useGetUnitsByFloor(
      selectedFloorId && selectedFloorId !== "none"
        ? selectedFloorId
        : undefined,
      {
        page: unitsPage,
        per_page: unitsPageSize,
        search_key: unitsSearch || undefined,
      },
    );
  const floorUnits = floorUnitsResponse?.data?.data || [];
  const floorUnitsTotalCount = floorUnitsResponse?.data?.meta?.total || 0;

  // Reset selected building if it no longer exists in the buildings list
  useEffect(() => {
    if (selectedBuildingId && buildings.length > 0) {
      const exists = buildings.some((b) => b.id === selectedBuildingId);
      if (!exists) {
        setSelectedBuildingId(null);
        setSelectedFloorId(null);
      }
    }
  }, [buildings, selectedBuildingId]);

  // Reset selected floor if it no longer exists in the floors list
  useEffect(() => {
    if (selectedFloorId && selectedFloorId !== "none" && floors.length > 0) {
      const exists = floors.some((f) => f.id === selectedFloorId);
      if (!exists) {
        setSelectedFloorId(null);
      }
    }
  }, [floors, selectedFloorId]);

  // Selection handlers
  const handleBuildingSelect = (id: number) => {
    setSelectedBuildingId(id);
    setSelectedFloorId(null);
    setFloorsPage(1);
    setFloorsSearch("");
    setUnitsPage(1);
    setUnitsSearch("");
  };

  const handleFloorSelect = (id: number | "none") => {
    setSelectedFloorId(id);
    setUnitsPage(1);
    setUnitsSearch("");
  };

  // --- Filtering & Pagination logic ---

  // Floors list (including "Units without Floor" virtual item)
  const hasVirtualFloorMatch = useMemo(() => {
    if (!hasUnitsWithoutFloor) return false;
    const virtualFloorNameEn = "Units without Floor";
    const virtualFloorNameAr = "وحدات بدون طابق";
    const searchLower = floorsSearch.toLowerCase();
    return (
      virtualFloorNameEn.toLowerCase().includes(searchLower) ||
      virtualFloorNameAr.includes(searchLower)
    );
  }, [hasUnitsWithoutFloor, floorsSearch]);

  const shouldAppendVirtual = useMemo(() => {
    if (!hasUnitsWithoutFloor) return false;
    const isLastPage =
      floors.length < floorsPageSize ||
      floorsPage * floorsPageSize >= floorsTotalCount;
    return (
      (floorsSearch === "" && isLastPage) ||
      (floorsSearch !== "" && hasVirtualFloorMatch)
    );
  }, [
    hasUnitsWithoutFloor,
    floors.length,
    floorsPage,
    floorsPageSize,
    floorsTotalCount,
    floorsSearch,
    hasVirtualFloorMatch,
  ]);

  const floorsList = useMemo<(FloorType | VirtualUnitType)[]>(() => {
    const list: (FloorType | VirtualUnitType)[] = [...floors];
    if (shouldAppendVirtual) {
      list.push({
        id: "none",
        name: {
          en: "Units without Floor",
          ar: "وحدات بدون طابق",
        },
        description: {
          en: "Units not assigned to any floor",
          ar: "الوحدات غير المعينة لأي طابق",
        },
      });
    }
    return list;
  }, [floors, shouldAppendVirtual]);

  // Units list
  const virtualUnits = useMemo(() => {
    let list = buildingUnits.filter((u: any) => !u.floor_id);
    if (unitsSearch) {
      list = list.filter(
        (u) =>
          (u.name[lang] || u.name.en || "")
            .toLowerCase()
            .includes(unitsSearch.toLowerCase()) ||
          (u.description?.[lang] || u.description?.en || "")
            .toLowerCase()
            .includes(unitsSearch.toLowerCase()),
      );
    }
    return list;
  }, [buildingUnits, unitsSearch, lang]);

  const paginatedVirtualUnits = useMemo(() => {
    const start = (unitsPage - 1) * unitsPageSize;
    return virtualUnits.slice(start, start + unitsPageSize);
  }, [virtualUnits, unitsPage, unitsPageSize]);

  const unitsItems = useMemo(() => {
    if (selectedFloorId === "none") {
      return paginatedVirtualUnits;
    }
    return floorUnits;
  }, [selectedFloorId, paginatedVirtualUnits, floorUnits]);

  const unitsTotalCount = useMemo(() => {
    if (selectedFloorId === "none") {
      return virtualUnits.length;
    }
    return floorUnitsTotalCount;
  }, [selectedFloorId, virtualUnits.length, floorUnitsTotalCount]);

  // --- Table Columns Configuration ---

  const buildingColumns = [
    {
      id: "building",
      name: t("hierarchy.building_name", "Building"),
      render: (building: BuildingType) => (
        <BuildingRow
          building={building}
          isSelected={building.id === selectedBuildingId}
          onClick={() => handleBuildingSelect(building.id)}
        />
      ),
    },
    {
      id: "actions",
      name: "",
      props: { textAlign: "right" as const, width: "70px" },
      render: (building: BuildingType) => (
        <BuildingActions
          building={building}
          onDelete={() => {
            if (selectedBuildingId === building.id) {
              setSelectedBuildingId(null);
              setSelectedFloorId(null);
            }
          }}
        />
      ),
    },
  ];

  const floorColumns = [
    {
      id: "floor",
      name: t("hierarchy.floor_name", "Floor"),
      render: (floor: any) => {
        if (floor.id === "none") {
          return (
            <Box
              {...keyboardClick} onClick={() => handleFloorSelect("none")}
              cursor="pointer"
              mx="-12px"
              my="-8px"
              px="12px"
              py="8px"
              bg={selectedFloorId === "none" ? "brand.600" : "transparent"}
              color={selectedFloorId === "none" ? "white" : "inherit"}
              _hover={
                selectedFloorId !== "none" ? { bg: "gray.50" } : undefined
              }
              w="full"
              h="full"
              transition="all 0.2s">
              <VStack alignItems="start" gap="0">
                <Text
                  fontSize="sm"
                  fontWeight="semibold"
                  color={selectedFloorId === "none" ? "white" : "gray.800"}>
                  {floor.name[lang] || floor.name.en}
                </Text>
                <Text
                  fontSize="xs"
                  color={selectedFloorId === "none" ? "brand.100" : "gray.500"}>
                  {floor.description[lang] || floor.description.en}
                </Text>
              </VStack>
            </Box>
          );
        }
        return (
          <FloorRow
            floor={floor}
            isSelected={floor.id === selectedFloorId}
            onClick={() => handleFloorSelect(floor.id)}
          />
        );
      },
    },
    {
      id: "actions",
      name: "",
      props: { textAlign: "right" as const, width: "70px" },
      render: (floor: any) => {
        if (floor.id === "none") return null;
        return (
          <FloorActions
            floor={floor}
            onDelete={() => {
              if (selectedFloorId === floor.id) {
                setSelectedFloorId(null);
              }
            }}
          />
        );
      },
    },
  ];

  const unitColumns = [
    {
      id: "unit",
      name: t("hierarchy.unit_name", "Unit"),
      render: (unit: any) => <UnitRow unit={unit} />,
    },
    {
      id: "actions",
      name: "",
      props: { textAlign: "right" as const, width: "70px" },
      render: (unit: any) => <UnitActions unit={unit} />,
    },
  ];

  return (
    <BaseCard
      mt={4}
      title={
        <HStack justify="space-between" align="center">
          <VStack align="start" gap="0">
            <HStack>
              <Icon as={LuBuilding2} size="md" color="brand.500" />
              <Text fontSize="md">
                {t("hierarchy.title", "Site Hierarchy")}
              </Text>
            </HStack>
            <Text fontSize="xs" color="gray.500">
              {t(
                "hierarchy.description",
                "Manage buildings, floors, and units for this site",
              )}
            </Text>
          </VStack>
        </HStack>
      }>
      <Grid
        templateColumns={{
          sm: "repeat(1, 1fr)",
          base: "repeat(2, 1fr)",
          md: "repeat(2, 1fr)",
          "2xl": "repeat(3, 1fr)",
        }}
        gap={6}
        pt={4}>
        {/* Column 1: Buildings */}
        <GridItem
          borderRight={{ lg: "1px solid" }}
          borderColor={{ lg: "gray.200" }}
          pr={{ lg: 6 }}>
          <VStack align="stretch" gap="3">
            <Text fontSize="sm" fontWeight="bold" color="gray.700">
              {t("hierarchy.buildings", "Buildings")}
            </Text>
            <BaseTable
              columns={buildingColumns}
              items={buildings}
              isLoading={isLoadingBuildings}
              length={buildingTotalCount}
              pageSize={buildingsPageSize}
              page={buildingsPage}
              onPageChange={setBuildingsPage}
              onSearch={(val) => {
                setBuildingsSearch(val);
                setBuildingsPage(1);
              }}
              onChangePageSize={(val) => {
                setBuildingsPageSize(Number(val));
                setBuildingsPage(1);
              }}
              PagepaginationProps={{
                display: "flex",
                flexDir: "column-reverse",
                gap: 3,
              }}
            />
          </VStack>
        </GridItem>

        {/* Column 2: Floors */}
        <GridItem
          borderRight={{ lg: "1px solid" }}
          borderColor={{ lg: "gray.200" }}
          pr={{ lg: 6 }}>
          <VStack align="stretch" gap="3" h="full">
            <Text fontSize="sm" fontWeight="bold" color="gray.700">
              {t("hierarchy.floors", "Floors")}
            </Text>
            {selectedBuildingId === null ? (
              <Box
                p={8}
                border="1px dashed"
                borderColor="gray.200"
                borderRadius="lg"
                textAlign="center"
                my="auto">
                <Text fontSize="xs" color="gray.500">
                  Select a building to view floors
                </Text>
              </Box>
            ) : (
              <BaseTable
                columns={floorColumns}
                items={floorsList}
                isLoading={isLoadingFloors}
                length={floorsTotalCount + (shouldAppendVirtual ? 1 : 0)}
                pageSize={floorsPageSize}
                page={floorsPage}
                onPageChange={setFloorsPage}
                onSearch={(val) => {
                  setFloorsSearch(val);
                  setFloorsPage(1);
                }}
                onChangePageSize={(val) => {
                  setFloorsPageSize(Number(val));
                  setFloorsPage(1);
                }}
                PagepaginationProps={{
                  display: "flex",
                  flexDir: "column-reverse",
                  gap: 3,
                }}
              />
            )}
          </VStack>
        </GridItem>

        {/* Column 3: Units */}
        <GridItem colSpan={{ sm: 1, base: 3, md: 3, xl: 1 }}>
          <VStack align="stretch" gap="3" h="full">
            <Text fontSize="sm" fontWeight="bold" color="gray.700">
              {t("hierarchy.units", "Units")}
            </Text>
            {selectedFloorId === null ? (
              <Box
                p={8}
                border="1px dashed"
                borderColor="gray.200"
                borderRadius="lg"
                textAlign="center"
                my="auto">
                <Text fontSize="xs" color="gray.500">
                  Select a floor to view units
                </Text>
              </Box>
            ) : (
              <BaseTable
                columns={unitColumns}
                items={unitsItems}
                isLoading={
                  selectedFloorId === "none" ? false : isLoadingFloorUnits
                }
                length={unitsTotalCount}
                pageSize={unitsPageSize}
                page={unitsPage}
                onPageChange={setUnitsPage}
                onSearch={(val) => {
                  setUnitsSearch(val);
                  setUnitsPage(1);
                }}
                onChangePageSize={(val) => {
                  setUnitsPageSize(Number(val));
                  setUnitsPage(1);
                }}
                PagepaginationProps={{
                  display: "flex",
                  flexDir: "column-reverse",
                  gap: 3,
                }}
              />
            )}
          </VStack>
        </GridItem>
      </Grid>
    </BaseCard>
  );
}
