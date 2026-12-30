"""Run with GDAL Python bindings in a scratch directory containing:
combined-now.json from https://github.com/evansiroky/timezone-boundary-builder/releases/download/2026f/timezones-now.geojson.zip
land.json from https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/ne_110m_land.geojson
Move the generated map-shapes.json to data/ after checking for updated timezone names.
Boundary data © OpenStreetMap contributors, ODbL 1.0. Land: Natural Earth.
"""
import json
from osgeo import ogr,gdal
ogr.UseExceptions()
gdal.SetConfigOption("OGR_GEOJSON_MAX_OBJ_SIZE","0")
def read(fn):
 ds=ogr.Open(fn)
 yield from ds.GetLayer()
def polygons(g):
 if g.GetGeometryName()=='POLYGON':
  yield g
 else:
  for x in g:
   if x.GetGeometryName() in ('MULTIPOLYGON','POLYGON','GEOMETRYCOLLECTION'):yield from polygons(x)
def path(g):
 out=''
 for poly in polygons(g):
  if poly.GetArea()<.16: continue
  for ring in poly:
   pts=[]
   for lon,lat,*_ in ring.GetPoints():
    point=(round((180+lon)*3),round((85-lat)*3))
    if not pts or pts[-1]!=point:pts.append(point)
   if pts[0]==pts[-1]:pts.pop()
   if len(pts)<3: continue
   out+='M'+' '.join(str(x)+' '+str(y) for x,y in pts)+'Z'
 return out
land=ogr.Geometry(ogr.wkbMultiPolygon)
for f in read('land.json'):
 for p in polygons(f.GetGeometryRef()): land.AddGeometry(p)
land=land.UnionCascaded().Intersection(ogr.CreateGeometryFromWkt('POLYGON((-180 -58, -180 85,180 85,180 -58,-180 -58))')).Buffer(.001)
data={}
for f in read('combined-now.json'):
 tz=f['tzid']
 g=f.GetGeometryRef()
 if g.GetArea()<.2:continue
 # Reduce vertices before clipping the timezone polygons to the same low resolution coastline
 t=g.Simplify(.035)
 if not t.IsValid():t=t.Buffer(0)
 pts=path(t.Intersection(land).Simplify(.145))
 if pts:data[tz]=pts
print(len(data),sum(map(len,data.values())))
open('map-shapes.json','w').write(json.dumps(data,separators=(',',':')))
