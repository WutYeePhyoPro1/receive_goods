<?php

namespace App\Http\Controllers;

use App\Customize\Common;
use App\Helpers\ExecutionTimer;
use App\Interfaces\ActionRepositoryInterface;
use App\Models\AddProductTrack;
use App\Models\BarcodeLabelTemplate;
use App\Models\changeTruckProduct;
use App\Models\Document;
use App\Models\DriverInfo;
use App\Models\GoodsReceive;
use App\Models\Log;
use App\Models\printTrack;
use App\Models\Product;
use App\Models\PurchaseOrderItem;
use App\Models\ReceiveGoodDocument;
use App\Models\ReceiveGoodFile;
use App\Models\ReceiveGoodProduct;
use App\Models\RemoveTrack;
use App\Models\ScanTrack;
use App\Models\Tracking;
use App\Models\UploadImage;
use App\Models\User;
use App\Models\UserBranch;
use App\Models\Vendor;
use App\Repositories\ActionRepository;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log as Logger;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Milon\Barcode\DNS1D;
use RuntimeException;

class ActionController extends Controller
{
    private ActionRepositoryInterface $repository;

    public function __construct(ActionRepository $repository)
    {
        $this->repository = $repository;
    }

    public function search_doc(Request $request)
    {
        $val = trim(strtoupper($request->data), ' ');
        $type = substr($val, 0, 2);
        $reg = get_branch_truck()[2];

        // $docs = Document::where('document_no',$val)
        //                 ->whereIn('received_goods_id',$reg)->first();
        // if($docs){
        //     return response()->json(['message'=>'dublicate'],400);
        // }
        $existingDoc = Document::where('document_no', $val)
            ->whereIn('received_goods_id', $reg)
            ->exists();  // Using exists() is more efficient than first()

        if ($existingDoc) {
            return response()->json(['message' => 'Document already exists'], 400);
        }

        $conn = DB::connection('master_product');

        if ($type == "PO") {
            $brch_con = '';
            if (!dc_staff()) {
                $user_brch = getAuth()->branch->branch_code;
                $brch_con = "and brchcode = '$user_brch'";
            }
            $data = $conn->select("
                select purchaseno,vendorcode,vendorname,productcode,productname,unitcount as unit,goodqty
                from  purchaseorder.po_purchaseorderhd aa
                inner join  purchaseorder.po_purchaseorderdt bb on aa.purchaseid= bb.purchaseid
                left join master_data.master_branch br on aa.brchcode= br.branch_code
            where statusflag <> 'C'
            and statusflag in ('P','Y')
            $brch_con
                and purchaseno= '$val'

            ");
            $conn = null;
            if ($data) {
                $this->repository->add_doc($data, $request->id);
                return response()->json($data, 200);
            } else {
                return response()->json(['message', 'not found'], 404);
            }
        } else if ($type != 'OU') {

            $data = $conn->select("
                select tohd.transferdocno as to_docno
                ,(select branch_name_eng from master_data.master_branch br where tohd.desbrchcode = br.branch_code) as to_branch
                ,todt.productcode as product_code,todt.productname as product_name,todt.unitcount as unit
                ,todt.transferoutqty as qty
                from inventory.trs_transferouthd tohd
                left join inventory.trs_transferoutdt todt on tohd.transferid= todt.transferid
                where tohd.transferdocno in ('$val')
                and tohd.statusid <> 'C'
            ");

            $conn = null;
            if ($data) {
                $this->repository->add_doc($data, $request->id);
                return response()->json($data, 200);
            } else {
                return response()->json(['message', 'not found'], 404);
            }
        } else if ($type == 'OU') {
            $user_brch = getAuth()->branch->branch_code;
            $docs = Document::where('outbound', $val)
                ->whereIn('received_goods_id', $reg)->first();
            if ($docs) {
                return response()->json(['message' => 'dublicate'], 400);
            }

            $conn = DB::connection('dc_connection');
            $data = $conn->select("
             select outbound_docuno,indock_docudate::date as date, vendor_code as frombranch,
            (select branch_name from master_data.master_branch where branch_code= outbounddoc.vendor_code) as frombranch_name,
            tpdoc.branch_code as Tobranch,
            (select branch_name from  master_data.master_branch where branch_code= tpdoc.branch_code)as Tobranch_name,
            ----,transfer_docuno,
            transfer_out_docno,
            tpdoc.product_code,tpdoc.product_name,
            ---product_quantity,
            product_quantity_transfer as Qty,mp.product_unit_code as unit
            ---, product_unit_pack
            --* ---docid,outboundid, TPdocno, productcode,
            from global_logistics.outbound_logistic as outbounddoc
            left join global_logistics.outbound_import as tpdoc
            on outbounddoc.outbound_id= tpdoc.outbound_id
			left join master_data.master_product mp on tpdoc.product_code=mp.product_code
            where outbound_docuno in ('$val')-- and transfer_out_docno ilike 'PO%
				and tpdoc.branch_code='$user_brch'
            Union all

            SELECT DISTINCT x.outbound_docuno,indock_docudate::date as date,x.vendor_code as frombranch,
            (select branch_name from master_data.master_branch where branch_code= x.vendor_code) as frombranch_name,
            --- aa.barcode_pallet_docuno,
                aa.branch_code::text AS Tobranch,
                (select branch_name from  master_data.master_branch where branch_code= aa.branch_code)as Tobranch_name,
                    bb.poinvoiceno as transfer_out_docno,po.product_code,product_name1 as product_name,product_quantity as qty,prod.product_unit_code
            FROM global_logistics.outbound_domestic aa
                LEFT JOIN global_logistics.inbound_onetime_barcode bb ON aa.barcode_pallet_docuno::text = bb.barcodepallet_docuno::text AND aa.onetime_barcode::text = bb.onetime_barcode::text
                LEFT JOIN master_data.master_branch br ON aa.branch_code::text = br.branch_code::text
                LEFT JOIN global_logistics.outbound_logistic x ON aa.outbound_id = x.outbound_id
                left join logistic.delivery_poi_branch_dt as po on poinvoiceno= po.poinvoice_no
                left join master_data.master_product as prod on
				po.product_code= prod.product_code
                where x.outbound_docuno in ('$val')
				and aa.branch_code::text='$user_brch'
                order by transfer_out_docno
            ");


            $receive = GoodsReceive::whereId($request->id)->first();
            if (!$receive->vendor_name) {
                // $vendor_name = $data[0]->vendorname ?? $data[0]->frombranch;
                $vendor_name = $data[0]->frombranch;
                $receive->update([
                    'vendor_name' => $vendor_name
                ]);
                $vendor = Vendor::where('vendor_name', $vendor_name)->first();
                if (!$vendor) {
                    $conn = DB::connection('master_product');
                    $ven_info = $conn->select("
                   select vendor_name,vendor_code,vendor_addr,vendor_conttel from configure.setap_vendor where
                    vendor_name = '$vendor_name'
                    ");
                    if (!$ven_info) {
                        $ven_info = $conn->select("select branch_code as vendor_code, branch_name_eng as vendor_name,branch_address1 as vendor_addr,tel as vendor_conttel from master_data.master_branch where branch_code='$vendor_name'");
                    } else {
                        $ven_info = $ven_info;
                    }
                    $ven_info = $ven_info[0];
                    // dd($ven_info);
                    Vendor::create([
                        'vendor_code' => $ven_info->vendor_code,
                        'vendor_name' => $ven_info->vendor_name,
                        'vendor_address' => $ven_info->vendor_addr,
                        'vendor_ph' => $ven_info->vendor_conttel
                    ]);
                }
            }
            $out_bounds = collect($data);
            foreach ($out_bounds as $item) {
                // $doc = Document::create([
                //     'document_no'       => $item->transfer_out_docno,
                //     'outbound'       => $item->outbound_docuno,
                //     'received_goods_id'  => $request->id,
                // ]);
                $doc = Document::updateOrCreate(
                    ['document_no' => $item->transfer_out_docno], // Condition to check existence
                    [
                        'outbound' => $item->outbound_docuno,
                        'received_goods_id' => $request->id,
                        'creator' => auth()->id(), // or set this manually
                        'updated_at' => now(),        // Laravel updates this automatically, but you can set explicitly
                    ]
                );
                $p_code = Product::updateOrCreate(
                    [
                        'document_id' => $doc->id,
                        'bar_code' => $item->product_code,
                        'qty' => (float) ($item->qty)
                    ],
                    [
                        'supplier_name' => $item->product_name,
                        'scanned_qty' => 0,
                        'unit' => $item->unit ?? null
                    ]
                );

                // $pd_code                = new Product();
                // $pd_code->document_id   = $doc->id;
                // $pd_code->bar_code       = $item->product_code ;
                // $pd_code->supplier_name = $item->product_name;
                // $pd_code->qty           = (float)($item->qty);
                // $pd_code->scanned_qty   = 0;
                // $pd_code->unit          = $item->unit??null;
                // $pd_code->save();
            }
            return response()->json($data, 200);
        }
    }

    public function ajaxUpdate()
    {
        $main_items = Item::all();
        $scanned_item = Scan::latest()->first();
        $excess_count = 5;

        return response()->json([
            'main_table' => View::make('partials.main_table', compact('main_items'))->render(),
            'scan_parent' => View::make('partials.scan_parent', compact('scanned_item'))->render(),
            'excess_div' => View::make('partials.excess_div', compact('excess_count'))->render(),
        ]);
    }

    //barcode scan
    public function barcode_scan(Request $request)
    {
        Session::forget('first_time_search_' . $request->id);
        $all = $request->data;
        $id = $request->id;
        $poi = false;
        $latestProductId = null;
        Logger::info(['AT' => 'hiii']);
        if (strtoupper(substr($all, 0, 2)) == 'PO' || strtoupper(substr($all, 0, 2)) == 'IC' || strtoupper(substr($all, 0, 2)) == 'AT') {
            $reg = get_branch_truck()[2];

            $all = strtoupper($all);
            $docs = Document::where('document_no', $all)
                ->whereIn('received_goods_id', $reg)->first();
            if ($docs) {
                return response()->json(['message' => 'dublicate'], 409);
            }
            $conn = DB::connection('master_product');
            $brch_con = '';
            if (!dc_staff()) {
                $user_brch = getAuth()->branch->branch_code;
                $brch_con = "and brchcode = '.$user_brch.'";
            }
            if (strtoupper(substr($all, 0, 2)) == 'PO') {
                $data = $conn->select("
                select purchaseno,vendorcode,vendorname,productcode,productname,unitcount as unit,goodqty
                from  purchaseorder.po_purchaseorderhd aa
                inner join  purchaseorder.po_purchaseorderdt bb on aa.purchaseid= bb.purchaseid
                left join master_data.master_branch br on aa.brchcode= br.branch_code
                where statusflag <> 'C'
                and statusflag in ('P','Y')
                $brch_con
                and purchaseno= '$all'
            ");
            } else {
                $data = $conn->select("
                    select tohd.transferdocno as to_docno
                    ,(select branch_name_eng from master_data.master_branch br where tohd.desbrchcode = br.branch_code) as to_branch
                    ,todt.productcode as product_code,todt.productname as product_name,todt.unitcount as unit
                    ,todt.transferoutqty as qty
                    from inventory.trs_transferouthd tohd
                    left join inventory.trs_transferoutdt todt on tohd.transferid= todt.transferid
                    where tohd.transferdocno in ('$all')
                    and tohd.statusid <> 'C'
                ");
            }
            $conn = null;
            if ($data) {
                $this->repository->add_doc($data, $id);
                return response()->json(['message' => 'success'], 200);
            } else {
                return response()->json(['message' => 'doc not found'], 404);
            }
        }
        // Only strip a supported unit prefix; never repair an invalid product barcode.
        if (!is_string($all) || !preg_match('/\A([SML]?)([0-9]+)\z/', $all, $barcodeParts)) {
            return response()->json(['message' => 'Invalid barcode'], 422);
        }

        $item = $barcodeParts[2];
        $unit = $barcodeParts[1] === '' ? 'S' : $barcodeParts[1];
        $doc_ids = Document::where('received_goods_id', $request->id)->pluck('id');

        $product = Product::whereIn('document_id', $doc_ids)
            ->where('bar_code', $item)
            // ->where('scann_pause', '!=', 1)
            ->whereNull('scann_pause')
            ->WhereNull('not_scan_remark')
            ->first();
        if ($product) {
            // $scann_count = 1;

            // if ($product->scann_count !== null) {
            //     $scann_count = $product->scann_count + 1;
            // }

            // $product->update([
            //     'scann_count' => $scann_count
            // ]);
            $all_product = Product::whereIn('document_id', $doc_ids)
                ->where('bar_code', $item)
                ->orderBy('id', 'asc')
                // ->where('scann_pause', '!=', 1)
                ->whereNull('scann_pause')
                ->WhereNull('not_scan_remark')
                ->get();
            $doc_no = $product->doc->document_no;
            $conn = DB::connection('master_product');
            try {
                if (in_array(getAuth()->branch_id, [17, 19, 20, 9])) {
                    $data = $conn->select("
                    select * from
                    (
                    select	 product_code, qty
                    from	dblink('dbname=pro1_awms host = 43.231.64.170 port=5432 user=superadmin password=W151_mware@house241SvrMain',
                    '
                    SELECT product_code,qty FROM (
                    SELECT product_code,product_code as barcode,product_unit_rate as qty FROM public.aw_master_product_rate UNION ALL
                    SELECT product_code,pack_barcode as barcode,product_unit_rate as qty FROM public.aw_master_product_rate UNION ALL
                    SELECT product_code,barcode_box as barcode,case when unit_rate_box=''0'' then product_unit_rate else unit_rate_box end as qty FROM public.aw_master_product_rate UNION ALL
                    SELECT product_code,barcode_pallet as barcode,case when unit_rate_box=''0'' then (product_unit_rate*unit_rate_pallet) else (unit_rate_pallet*unit_rate_box) end as qty FROM public.aw_master_product_rate
                    )rt
                    WHERE barcode=''$all''')
                    as temp(product_code varchar(50),qty varchar(50))
                    )as erpdb
                ");
                    $qty = (int) ($data[0]->qty) == 0 ? 1 : (int) ($data[0]->qty);
                } else {
                    $qty = 1;
                }

                $per = $qty;
                $total_scan = $qty;
                $count = 0;
                $affectedDocumentIds = [];
                if ($request->car == '') {
                    $driver_info = DriverInfo::where(['received_goods_id' => $id, 'user_id' => getAuth()->id])
                        ->whereNull('duration')
                        ->first();
                } else {
                    $driver_info = DriverInfo::where('id', $request->car)
                        ->first();
                }

                if (count($all_product) == 1) {
                    $scann_qty = 1;
                    $scanned = $product->scanned_qty + $qty;
                    $scann_count = $product->scann_count + $scann_qty;
                    $product->update([
                        'scanned_qty' => $scanned,
                        'scann_count' => $scann_count,
                    ]);
                    $latestProductId = $product->id;
                    $affectedDocumentIds[] = $product->document_id;
                    // product code တခုထက်ပို
                } elseif (count($all_product) > 1) {
                    $full_pd = Product::whereIn('document_id', $doc_ids)
                        ->where('bar_code', $item)
                        ->where(DB::raw('qty'), '>', DB::raw('scanned_qty'))
                        ->orderBy('id')
                        ->get();
                    $count = 0;
                    if (count($full_pd) > 0) {
                        if ($request->car == '') {
                            $driver_info = DriverInfo::where(['received_goods_id' => $request->id, 'user_id' => getAuth()->id])
                                ->whereNull('duration')
                                ->first();
                        } else {
                            $driver_info = DriverInfo::where('id', $request->car)
                                ->first();
                        }

                        foreach ($all_product as $index => $item) {

                            if ($total_scan < 1) {
                                break;
                            }
                            $sub = $item->qty - $item->scanned_qty;
                            if ($item->qty > $item->scanned_qty && $sub >= $total_scan) {
                                if ($count > 0) {
                                    $update_time = Carbon::now()->addSecond();
                                } else {
                                    $update_time = Carbon::now();
                                }

                                $scann_qty = 1;
                                $scann_count = $item->scann_count + $scann_qty;
                                $scanned = $item->scanned_qty + $total_scan;
                                Product::where('id', $item->id)->update([
                                    'scanned_qty' => $scanned,
                                    'updated_at' => $update_time,
                                    'scann_count' => $scann_count,
                                ]);
                                $latestProductId = $item->id;
                                $affectedDocumentIds[] = $item->document_id;
                                $pd_code = $this->repository->add_track($driver_info->id, $item->id, $total_scan, $item->document_id, $update_time, $unit, $per);
                                $count++;
                                break;
                            } else if ($item->qty > $item->scanned_qty && $sub < $total_scan && $index != count($all_product) - 1) {

                                if ($sub < $total_scan) {
                                    $scanned = $item->qty;
                                    $total_scan = $total_scan - $sub;
                                    $added = $sub;
                                } else {
                                    $scanned = $item->scanned_qty + $total_scan;
                                    $total_scan = 0;
                                    $added = $total_scan;
                                }

                                if ($count > 0) {
                                    $update_time = Carbon::now()->addSecond();
                                } else {
                                    $update_time = Carbon::now();
                                }
                                $scann_qty = 1;
                                $scann_count = $item->scann_count + $scann_qty;
                                $scanned = $item->scanned_qty + $total_scan;
                                Product::where('id', $item->id)->update([
                                    'scanned_qty' => $scanned,
                                    'updated_at' => $update_time,
                                    'scann_count' => $scann_count,
                                ]);
                                $latestProductId = $item->id;
                                $affectedDocumentIds[] = $item->document_id;

                                $pd_code = $this->repository->add_track($driver_info->id, $item->id, $added, $item->document_id, $update_time, $unit, $per);
                            } elseif ($index == count($all_product) - 1) {
                                $scanned = $item->scanned_qty + $total_scan;
                                if ($count > 0) {
                                    $update_time = Carbon::now()->addSecond();
                                } else {
                                    $update_time = Carbon::now();
                                }
                                $scann_qty = 1;
                                $scann_count = $item->scann_count + $scann_qty;
                                $scanned = $item->scanned_qty + $total_scan;
                                Product::where('id', $item->id)->update([
                                    'scanned_qty' => $scanned,
                                    'updated_at' => $update_time,
                                    'scann_count' => $scann_count,
                                ]);
                                $latestProductId = $item->id;
                                $affectedDocumentIds[] = $item->document_id;
                                $pd_code = $this->repository->add_track($driver_info->id, $item->id, $total_scan, $item->document_id, $update_time, $unit, $per);
                            }


                            $count++;
                        }
                    } else {
                        $exceed_pd = Product::whereIn('document_id', $doc_ids)
                            ->where('bar_code', $item)
                            ->orderBy('id', 'desc')
                            ->first();

                        if ($exceed_pd) {
                            $exceed_qty = $exceed_pd->scanned_qty + $total_scan;
                            Product::where('id', $exceed_pd->id)->update([
                                'scanned_qty' => $exceed_qty
                            ]);
                            $latestProductId = $exceed_pd->id;
                            $affectedDocumentIds[] = $exceed_pd->document_id;
                        }
                    }
                }

                if (isset($driver_info) && $count == 0) {
                    $pd_code = $this->repository->add_track($driver_info->id, $product->id, $total_scan, $product->document_id, null, $unit, $per);
                }
                $receive_good = GoodsReceive::find($request->id);
                if ($receive_good->start_date == '') {
                    $receive_good->update([
                        'start_date' => Carbon::now()->format('Y-m-d'),
                        'start_time' => Carbon::now()->format('H:i:s')
                    ]);
                }
                $cur_car = DriverInfo::find($request->car);
                if (!isset($cur_car->start_date)) {
                    $cur_car->update([
                        'start_date' => Carbon::now()->format('Y-m-d'),
                        'start_time' => Carbon::now()->format('H:i:s')
                    ]);
                    Session::put('first_time_search_' . $request->id, $pd_code);
                }

                // $scann_count = 1;
                // if ($product->scann_count !== null) {
                //     $scann_count = $product->scann_count + 1;
                // }

                // $product->update([
                //     'scann_count' => $scann_count
                // ]);

                return response()->json([
                    'message' => 'success',
                    'product_id' => $latestProductId ?? $product->id,
                    'bar_code' => $product->bar_code,
                    'pd_code' => $pd_code ?? $product->bar_code,
                    'document_ids' => array_values(array_unique(
                        $affectedDocumentIds ?: [$product->document_id]
                    )),
                ], 200);

                // return response()->json([
                //     'doc_no' => $doc_no,
                //     'bar_code' => $barcode,
                //     'data' => $product,
                //     'scanned_qty' => $qty,
                //     'pd_code' => $pd_code,
                //     'scann_count' => $scann_count
                // ], 200);

            } catch (\Exception $e) {
                logger($e);
                return response()->json(['message' => 'Something wrong, Connect SD HO'], 500);
                // Server Time Out Please Try Again
            }
        } else {
            return response()->json(['message' => 'Not found'], 404);
        }
    }

    public function receive_po(Request $request)
    {
        $purchaseno = $request->purchaseno;
        $id = $request->id;

        $purchase_orders = getPODocument($purchaseno);


        $po_document = Document::where('document_no', $purchaseno)
            ->where('received_goods_id', $id)->first();

        // $isPoFetched = $po_document->purchase_order_items()->whereNotNull('listno')->exists(); // PO Document မှလိုအပ်သော  dataများကိုဆွဲယူပြီးပြီလား။
        // $hasPOEmployee = $po_document->employeecode;
        // info(['ispofetched' =>$isPoFetched,'haspoemployee' =>$hasPOEmployee]);
        // if(!$isPoFetched || !$hasPOEmployee) {
        //     // $purchase_orders = getPODocument($purchaseno);
        //     if ($purchase_orders) {
        //         $this->repository->sync_doc($purchase_orders, $request);
        //     }
        // }
        $poItems = $po_document->purchase_order_items()
            ->whereNotNull('listno')
            ->get(['bar_code', 'listno']);

        $hasMissingItems = collect($purchase_orders)->contains(
            function ($po) use ($poItems) {
                return !$poItems->contains(function ($item) use ($po) {
                    return (string) $item->bar_code === (string) $po->productcode
                        && (string) $item->listno === (string) $po->listno;
                });
            }
        );

        $hasPOEmployee = $po_document->employeecode;

        if ($purchase_orders && ($hasMissingItems || !$hasPOEmployee)) {
            $this->repository->sync_doc($purchase_orders, $request);
        }

        if ($purchase_orders) {
            // $this->repository->sync_doc($purchase_orders, $request);

            $document = Document::where('document_no', $purchaseno)
                ->where('received_goods_id', $id)->first();

            $filtered_products = $this->getFilteredProduct($document);

            $purchase_orders = collect($purchase_orders);
            $document['vatrate'] = $purchase_orders->first()?->vatrate;
            // dd($products);
            return response()->json([
                'message' => 'success',
                'data' => [
                    "document" => $document,
                    "products" => $filtered_products
                ]
            ], 200);
        } else {
            return response()->json(['message' => 'doc not found'], 404);
        }
    }

    public function getFilteredProduct($document)
    {
        $products = PurchaseOrderItem::where('document_id', $document->id)
            ->whereNotNull('listno')
            ->orderBy('id', 'asc')
            ->get();

        // => To Prevent Manual RG in ERP , (cuz we don't know user type rg in ERP)
        $po_histories = collect(getPOHistory($document->document_no));
        // dd($po_histories);
        $received_sums = getReceivedSums($document->document_no, $po_histories);
        $r008_lists = $po_histories->whereIn('status_r008', ['N', 'F'])->pluck('ref_list_no')->toArray();
        // dd($r008_lists);

        $filtered_products = $products->map(function ($product) use ($received_sums) {
            $listno = $product->listno;
            $received_qty = $received_sums[$product->bar_code][$listno] ?? 0;
            // $product->remaining_qty = $product->qty - $received_qty;
            $product->remaining_qty = (string) ($product->qty - $received_qty);
            return $product;
        })
            ->filter(function ($product) {
                return $product->remaining_qty > 0;
            })
            ->filter(function ($product) use ($r008_lists) {
                return !in_array($product->listno, $r008_lists) || $product->r008 === false;
            })
            ->values(); // Reset keys
        // dd($filtered_products);

        return $filtered_products;
    }

    public function save_rg(Request $request)
    {
        // dd($request);

        $timer = new ExecutionTimer(55);

        DB::beginTransaction();
        DB::connection('master_product')->beginTransaction();
        try {
            // Start Prevent Two User Save RG
            $document = Document::where('document_no', $request?->po_no)
                ->where('received_goods_id', $request?->scan_id)->first();
            // dd($document);

            $filtered_products = $this->getFilteredProduct($document);
            if ($filtered_products->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No products available for receiving.',
                ], 422);
            }
            // End Prevent Two User Save RG


            $r008 = isset($request['r008']) ? true : false;

            $user = auth()->user();
            $user_id = $user->id;

            // Start Receive Good Document
            $receive_good_document = ReceiveGoodDocument::create([
                "document_id" => $request->scan_id,
                "vendor_code" => $request->vendor_code,
                "po_no" => $request->po_no,
                "branch_id" => $request->branch_id,
                "delivery_note" => $request->delivery_note,
                "delivery_date" => $request->delivery_date,
                "ship_by" => $request->ship_by,
                "receive_type" => $request->receive_type,
                "r008" => $r008,
                "total_amount" => $request->total_amount,
                "user_id" => $user_id,
                "remark" => $request->remark,
                "date" => $request->form_doc_date,
                "gr_by" => $request->gr_by
            ]);
            // End Receive Good Document


            // Start Receive Good Product
            $product_code = $request['product_code'];
            $product_name = $request['product_name'];
            $unit = $request['unit'];
            $po_qty = $request['po_qty'];
            $gr_qty = $request['gr_qty'];

            $price = $request['price'];
            $amount = $request['amount'];

            $product_id = $request['product_id'];

            $line_remark = $request['line_remark'];
            $discount = $request['discount'];
            $ref_list_no = $request['ref_list_no'];


            for ($i = 0; $i < count($product_code); $i++) {
                $data = [
                    'receive_good_document_id' => $receive_good_document->id,
                    'product_code' => $product_code[$i],
                    'product_name' => $product_name[$i],
                    'unit' => $unit[$i],
                    'po_qty' => $po_qty[$i],
                    'gr_qty' => $gr_qty[$i],
                    'price' => $price[$i],
                    'amount' => $amount[$i],
                    'product_id' => $product_id[$i],
                    'remark' => $line_remark[$i],
                    'discount' => $discount[$i],
                    'ref_list_no' => $ref_list_no[$i]
                ];
                ReceiveGoodProduct::create($data);
            }
            // End Receive Good Product


            // Start Auto RG To ERP
            $receive_good_document_id = $receive_good_document->id;
            $this->rg_document($receive_good_document_id, $request);
            // End Auto RG To ERP

            // Start PO Status Update
            $updated_po_document_count = updatePOStatus($request->all(), $receive_good_document);
            // End PO Status Update

            // sleep(10);

            $timer->check();
            DB::commit();
            DB::connection('master_product')->commit();

            return response()->json([
                'success' => true,
                'message' => "Receive Good Document created in ERP software successfully!",
                'data' => $receive_good_document,
            ]);

        } catch (RuntimeException $e) {

            DB::rollBack();
            DB::connection('master_product')->rollBack();

            Logger::info($e);
            return response()->json([
                'success' => false,
                'message' => 'Receive Good စာရွက် တင်သွင်းနေစဉ် အချိန်ကြာမြင့်သွားပါသည်။ အင်တာနက်လိုင်း စစ်ဆေးပြီး ထပ်မံကြိုးစားပါ။'
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            DB::connection('master_product')->rollBack();

            Logger::info($e);
            Logger::info("There is an error in saving RG Document." . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'There is an error in saving RG Document.'
            ]);

        }
    }

    public function receive_r008(Request $request)
    {
        $rg_no = $request->rg_no;

        $receive_good_document = ReceiveGoodDocument::with('document', 'vendor')
            ->whereHas('receive_good_files', function ($q) use ($rg_no) {
                $q->where('file', $rg_no);
            })
            ->first();

        $conn = DB::connection('defective_product');
        $statuses = $conn->select("
            SELECT *
            FROM public.r008_subject
            ORDER BY subjectr008_id ASC
            LIMIT 100
        ");
        // dd($statuses);

        $rg_products = $receive_good_document
            ->receive_good_products()
            // ->whereColumn('po_qty', '!=', 'gr_qty')
            ->get();

        // Start Seperate RG or R008
        $diff_product_lists = $receive_good_document
            ->receive_good_products()
            ->whereColumn('po_qty', '!=', 'gr_qty')
            ->pluck('ref_list_no');
        // dd($diff_product_lists);

        $products = PurchaseOrderItem::where('document_id', $receive_good_document?->document?->id)
            ->whereNotNull('listno')
            ->whereIn('listno', $diff_product_lists)
            ->orderBy('id', 'asc')
            ->update([
                'r008' => true,
            ]);

        // End Seperate RG or R008

        return response()->json([
            'message' => 'success',
            'data' => [
                'rg_document' => $receive_good_document,
                'rg_products' => $rg_products,
                'statuses' => $statuses
            ]
        ]);
    }


    public function rg_document($receive_good_document_id, Request $request)
    {
        $receive_good_document = ReceiveGoodDocument::find($receive_good_document_id);

        $insert_rg_document = generateRGDocHeader($request->all(), $receive_good_document);
        $rg_document = $insert_rg_document[0];
        // dd($insert_rg_document);

        $receive_good_products = $receive_good_document->receive_good_products;
        $list_no = 0;
        foreach ($receive_good_products as $product) {
            $list_no++;
            $product['list_no'] = $list_no; // Use the updated value
            // $product['ref_list_no'] = count($receive_good_products);
            $product['receive_no'] = $rg_document->receive_no;

            $rg_document_detail = generateRGDocDetail($product);

            // Start Adding Inventory Stockcard
            $product['docudate'] = $rg_document->receive_date;
            $product['docuno'] = $rg_document->receive_no;
            $product['brchcode'] = $rg_document->branch_code;
            $product['vatrate'] = $request->vatrate;
            // dd($request->vatrate);
            $invendoty_stockcard = generateInventoryStockCard($product);
            // End Adding Invendoty Stockcard
        }

        // => Store RG Document No In Portal
        $rg_doc_no = $rg_document->receive_no;
        $receive_good_file = new ReceiveGoodFile();
        $receive_good_file->receive_good_document_id = $receive_good_document_id;
        $receive_good_file->name = 'Receive Good';
        $receive_good_file->file = $rg_doc_no;
        $receive_good_file->save();
    }

    public function removeProduct(Request $request, string $id)
    {
        // dd($id);
        $receive_good_product = ReceiveGoodProduct::findOrFail($id);
        $ref_list_no = $receive_good_product?->ref_list_no;

        $receive_good_document_id = $receive_good_product?->receive_good_document_id;
        $receive_good_document = ReceiveGoodDocument::where('id', $receive_good_document_id)->first();

        $purchase_order_item = PurchaseOrderItem::where('document_id', $receive_good_document?->document?->id)->where('listno', $ref_list_no)->first();
        // dd($purchase_order_item);
        $purchase_order_item->update([
            'r008' => false,
        ]);

        return response()->json([
            'success' => true,
        ]);
    }


    //edit scan
    public function edit_scan(Request $request)
    {
        $track = Tracking::where(['product_id' => $request->product, 'driver_info_id' => $request->driver])->get();
        $qty = $request->val;
        $old = $request->old;
        $change = $old - $qty;
        // dd($track);
        foreach ($track as $item) {
            if ($change >= $item->scanned_qty) {
                $sub_qty = $item->scanned_qty - 1;
                Tracking::where('id', $item->id)->update([
                    'scanned_qty' => 1
                ]);
                $change = $change - $sub_qty;
            } else {
                $final = $item->scanned_qty - $change;
                Tracking::where('id', $item->id)->update([
                    'scanned_qty' => $final
                ]);
                break;
            }
        }
        $pd = Product::where('id', $request->product)->first();
        $product_scan = $pd->scanned_qty - ($old - $qty);
        Product::where('id', $request->product)->update([
            'scanned_qty' => $product_scan
        ]);


        return response()->json(200);
    }

    //confirm/continue Button click
    public function confirm(Request $request)
    {

        $receive = GoodsReceive::where('id', $request->id)->first();
        $doc = Document::where('received_goods_id', $request->id)->get();
        $driver = DriverInfo::where('received_goods_id', $request->id)
            ->where('user_id', getAuth()->id)
            ->whereNull('duration')->first();
        $driver_last = DriverInfo::where('received_goods_id', $request->id)->orderBy('id', 'desc')->first();
        if ($driver) {
            $start = strtotime($driver->start_date . ' ' . $driver->start_time);
            $now = Carbon::now()->timestamp;
            $diff = $now - $start;

            $data = $this->repository->get_remain($request->id);
            $hour = (int) ($diff / 3600);
            $min = (int) (($diff % 3600) / 60);
            $sec = (int) (($diff % 3600) % 60);
            $pass = sprintf('%02d:%02d:%02d', $hour, $min, $sec);
            $this_scanned = get_scanned_qty($driver->id);

            $driver->update([
                'car_scanning' => 0,
                'duration' => $pass
            ]);

            if (cur_truck_sec($driver->id) < 86401) {
                $receive->update([
                    'total_duration' => get_all_duration_second($driver->id),
                    'remaining_qty' => $data['remaining'],
                    'exceed_qty' => $data['exceed'],
                    'status' => 'incomplete'
                ]);
                $driver->update([
                    'scanned_goods' => $this_scanned,
                    'duration' => $pass,
                    'car_scanning' => 0
                ]);
            } else {
                return response()->json(500);
            }
        } elseif ($driver_last) {

            $totalSeconds = timeToTotalSeconds($request->timecount);
            $data = $this->repository->get_remain($request->id);
            $last_this_scanned = get_scanned_qty($driver_last->id);
            $driver_last->update([
                'car_scanning' => 0,
                'duration' => $request->timecount,
            ]);
            if ($totalSeconds < 86401) {
                $receive->update([
                    'total_duration' => get_all_duration_second($driver_last->id),
                    'remaining_qty' => $data['remaining'],
                    'exceed_qty' => $data['exceed'],
                    'status' => 'incomplete'
                ]);

                $driver_last->update([
                    'scanned_goods' => $last_this_scanned,
                    'duration' => $request->timecount,
                    'car_scanning' => 0
                ]);
            } else {
                return response()->json(500);
            }
        } else {
            $receive->update([
                'total_duration' => '00:00:00',
                'status' => 'incomplete',
            ]);
        }
        return response()->json(200);
    }

    //click complete btn
    public function finish_goods($id, $timeContValue)
    {
        $receive = GoodsReceive::where('id', $id)->first();
        $driver = DriverInfo::where('received_goods_id', $id)
            ->where('scan_user_id', auth()->id())
            ->orderBy('id', 'desc')
            ->first();

        $start_time = strtotime($driver->start_date . ' ' . $driver->start_time);
        $now = strtotime(Carbon::now()->format('Y-m-d H:i:s'));
        $data = $this->repository->get_remain($id);
        $diff = $now - $start_time;
        $hour = (int) ($diff / 3600);
        $min = (int) (($diff % 3600) / 60);
        $sec = (int) (($diff % 3600) % 60);
        $time = sprintf('%02d:%02d:%02d', $hour, $min, $sec);

        $this_scanned = get_scanned_qty($driver->id);
        if ($driver) {
            // $maxTime = "24:00:00";

            // // Check if $timeContValue is valid
            // if ($timeContValue > $maxTime) {
            //     $timeContValue = "00:00:00";
            // }
            // $receive->update([
            //     'status'                => 'complete'
            // ]);

            $driver->update([
                'car_scanning' => 0,
                'duration' => $timeContValue,
                'status' => 'complete'
            ]);

            $receive->update([
                'total_duration' => get_all_duration_second($driver->id),
                'remaining_qty' => $data['remaining'],
                'exceed_qty' => $data['exceed'],
                'status' => 'complete'
            ]);


            // if(cur_truck_sec($driver->id) < 86401)
            if (timeToTotalSeconds($timeContValue) < 86401)
                ; {
                $receive->update([
                    'total_duration' => get_all_duration_second($driver->id),
                    'remaining_qty' => $data['remaining'],
                    'exceed_qty' => $data['exceed'],
                    'status' => 'complete'
                ]);

                $driver->update([
                    'scanned_goods' => $this_scanned,
                    // 'duration'      => $timeContValue,
                    // 'car_scanning' =>  0
                ]);

                return response()->json(200);
            }
            return response()->json(500);
        }
    }

    //click delete excess btn
    public function del_exceed(Request $request)
    {
        $product = Product::where('id', $request->id)->first();
        $remove_qty = $product->scanned_qty - $product->qty;
        // dd($product,$remove_qty);
        $product->update([
            'scanned_qty' => $product->qty
        ]);

        $del = new RemoveTrack();
        $del->received_goods_id = $product->doc->received_goods_id;
        $del->user_id = getAuth()->id;
        $del->product_id = $request->id;
        $del->remove_qty = $remove_qty;
        $del->save();

        return response()->json(200);
    }

    public function pass_vali(Request $request)
    {
        $emplyee = explode('&', $request->data)[0];
        $emplyee = explode('=', $emplyee)[1];
        $password = explode('&', $request->data)[1];
        $password = explode('=', $password)[1];
        $user = User::where('employee_code', $emplyee)->first();
        $user_branch = getAuth()->branch_id;
        $same_br = false;
        //return response()->json($user,200);
        // dd($user, $user_branch);
        if (isset($user)) {

            $branch_exst = UserBranch::where(['user_id' => $user->id, 'branch_id' => $user_branch])->first();

            if ($branch_exst || $user_branch == $user->branch_id) {
                $same_br = true;
            }
            if ($same_br && Hash::check($password, $user->password) && ($user->role == 4 || $user->role == 3))
                if ($same_br && Hash::check($password, $user->password) && ($user->role == 3 || $user->role == 4)) {
                    return response()->json($user, 200);
                } else {
                    return response()->json(['message' => 'Credential Does Not Match'], 404);
                }
        } else {
            return response()->json(['message' => 'Not found'], 404);
        }
    }

    public function add_product(Request $request)
    {
        Common::Log(route('add_product'), "manually add product qty");

        $product = Product::find($request->product);
        $track = Tracking::where(['driver_info_id' => $request->car_id, 'product_id' => $request->product, 'user_id' => getAuth()->id])->first();

        $scan_track = ScanTrack::where(['driver_info_id' => $request->car_id, 'product_id' => $request->product, 'user_id' => getAuth()->id, 'unit' => 'S'])->first();
        $product->update([
            'scanned_qty' => $product->scanned_qty + $request->data,
            'updated_at' => Carbon::now()
        ]);

        Document::where('id', $product->document_id)->update([
            'updated_at' => Carbon::now()
        ]);

        if ($track) {
            $track->update([
                'scanned_qty' => $track->scanned_qty + $request->data
            ]);
        } else {
            $track = new Tracking();
            $track->driver_info_id = $request->car_id;
            $track->product_id = $request->product;
            $track->scanned_qty = $request->data;
            $track->user_id = getAuth()->id;
            $track->save();
        }

        if ($scan_track) {
            $scan_track->update([
                'count' => $scan_track->count + $request->data
            ]);
        } else {
            $scan_track = new ScanTrack();
            $scan_track->driver_info_id = $request->car_id;
            $scan_track->product_id = $request->product;
            $scan_track->user_id = getAuth()->id;
            $scan_track->unit = 'S';
            $scan_track->per = 1;
            $scan_track->count = $request->data;
            $scan_track->save();
        }

        $product_track = new AddProductTrack();
        $product_track->authorize_user = $request->auth;
        $product_track->by_user = getAuth()->id;
        $product_track->truck_id = $request->car_id;
        $product_track->product_id = $request->product;
        $product_track->added_qty = $request->data;
        $product_track->save();

        return response()->json(200);
    }

    public function show_remark($id)
    {
        $pd = Product::find($id);
        $remark = $pd->remark == null ? '' : $pd->remark;
        return response()->json($remark, 200);
    }

    public function store_remark(Request $request)
    {
        // $request->validate([
        // ]);
        if ($request->type == 'all') {
            $receive = GoodsReceive::find($request->id);
            if ($receive) {
                $receive->update([
                    'remark' => $request->data
                ]);
                return response(200);
            }
        } else {
            $product = Product::find($request->id);
            if (!isset($product->remark)) {
                $product->update([
                    'remark' => $request->data
                ]);
                return response(200);
            }
        }
    }

    public function show_image(Request $request)
    {
        $image = UploadImage::where('received_goods_id', $request->id)->get();
        $truck = DriverInfo::where('received_goods_id', $request->id)->get();

        if ($image) {
            foreach ($image as $item) {
                if (!Storage::exists('public/' . $item->file)) {
                    $ftp_file = Storage::disk('ftp')->get($item->file);

                    Storage::disk('public')->put($item->file, $ftp_file);
                    $item->update([
                        'public' => 1
                    ]);
                }
            }
            return response()->json(['image' => $image, 'truck' => $truck], 200);
        }
    }

    public function start_count($id)
    {
        //dd('my name is ahrkarkyaw');
        $main = GoodsReceive::find($id);
        $driver = DriverInfo::where('received_goods_id', $id)
            ->whereNull('start_time')->first();

        if ($driver) {
            if ($main->start_data == null) {
                $main->update([
                    'start_date' => Carbon::now()->format('Y-m-d'),
                    'start_time' => Carbon::now()->format('H:i:s')
                ]);
                $driver->update([
                    'start_date' => Carbon::now()->format('Y-m-d'),
                    'start_time' => Carbon::now()->format('H:i:s')
                ]);
            }
        }
        return response(200);
    }

    public function print_track(Request $request)
    {
        $dub_pr = printTrack::where(['product_id' => $request->id, 'bar_type' => $request->type, 'reason' => $request->reason,])->whereDate('created_at', Carbon::today())->first();
        if ($dub_pr) {

            $dub_pr->update([
                'quantity' => $dub_pr->quantity + $request->qty
            ]);
        } else {

            $track_pr = new printTrack();
            $track_pr->product_id = $request->id;
            $track_pr->by_user = getAuth()->id;
            $track_pr->quantity = $request->qty;
            $track_pr->bar_type = $request->type;
            $track_pr->reason = $request->reason;
            $track_pr->save();
        }

        return response(200);
    }

    public function barcode_print(Request $request, Product $id)
    {
        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:500'],
            'type' => ['required', 'string', Rule::in(['1', '2', '3', 'template'])],
            'template_id' => ['required_if:type,template', 'integer', 'exists:barcode_label_templates,id'],
        ]);

        if ($data['type'] === 'template') {
            $template = BarcodeLabelTemplate::findOrFail($data['template_id']);
            $printedAt = now();
            $barcode = new DNS1D();
            $moduleWidthUnits = 5;
            $quietZoneUnits = 20;
            $barcodeHtml = $barcode->getBarcodeSVG(
                (string) ($id->bar_code ?: '1'),
                'C128',
                $moduleWidthUnits,
                70,
                'black',
                false,
                true
            );
            $barcodeHtml = preg_replace_callback(
                '/<svg\b([^>]*)>/',
                function (array $matches) use ($quietZoneUnits): string {
                    preg_match('/\bwidth="([0-9.]+)"/', $matches[1], $width);
                    preg_match('/\bheight="([0-9.]+)"/', $matches[1], $height);
                    if (!isset($width[1], $height[1])) {
                        throw new RuntimeException('Unable to determine generated barcode dimensions.');
                    }

                    $attributes = preg_replace('/\bwidth="[^"]+"/', 'width="100%"', $matches[1], 1);
                    $attributes = preg_replace('/\bheight="[^"]+"/', 'height="100%"', $attributes, 1);
                    $viewBoxWidth = (float) $width[1] + ($quietZoneUnits * 2);

                    return '<svg' . $attributes . ' viewBox="-' . $quietZoneUnits . ' 0 ' . $viewBoxWidth . ' ' . $height[1]
                        . '" preserveAspectRatio="none" style="display:block;width:100%;height:100%;">';
                },
                $barcodeHtml,
                1
            );

            return view('user.receive_goods.barcode_template_print', [
                'product' => $id,
                'quantity' => (int) $data['qty'],
                'template' => $template,
                'barcodeHtml' => $barcodeHtml,
                'printedAt' => $printedAt,
                'autoPrint' => true,
            ]);
        }

        $barcode = new DNS1D();
        $barcodeHeight = (int) $data['type'] === 2 ? 14 : ((int) $data['type'] === 3 ? 27 : 28);
        $barcodeHtml = $barcode->getBarcodeSVG(
            (string) ($id->bar_code ?: '1'),
            'C128',
            0.9,
            $barcodeHeight,
            'black',
            false,
            true
        );

        return view('user.receive_goods.barcode_pdf', [
            'product' => $id,
            'quantity' => (int) $data['qty'],
            'type' => (int) $data['type'],
            'barcodeHtml' => $barcodeHtml,
            'printedAt' => now()->format('d/m/Y h:i:s A'),
            'autoPrint' => true,
        ]);
    }

    public function barcode_print_pdf(Request $request, Product $id)
    {
        $data = $request->validate([
            'qty' => ['required', 'integer', 'min:1', 'max:500'],
            'type' => ['required', 'integer', 'in:1,2,3'],
        ]);

        $barcode = new DNS1D();
        $barcodeHeight = (int) $data['type'] === 2 ? 14 : ((int) $data['type'] === 3 ? 27 : 28);
        $barcodeHtml = $barcode->getBarcodeHTML(
            (string) ($id->bar_code ?: '1'),
            'C128',
            0.9,
            $barcodeHeight,
            'black',
            false
        );

        $pdf = Pdf::loadView('user.receive_goods.barcode_pdf', [
            'product' => $id,
            'quantity' => (int) $data['qty'],
            'type' => (int) $data['type'],
            'barcodeHtml' => $barcodeHtml,
            'printedAt' => now()->format('d/m/Y h:i:s A'),
        ])->setPaper([0, 0, 311.76, 76.32]);

        return $pdf->stream('barcode-' . $id->bar_code . '.pdf');
    }

    public function barcode_preview(Request $request, Product $id)
    {
        $data = validator([
            'qty' => $request->query('qty', 6),
            'type' => $request->query('type', 1),
        ], [
            'qty' => ['required', 'integer', 'min:1', 'max:500'],
            'type' => ['required', 'integer', 'in:1,2,3'],
        ])->validate();

        $barcode = new DNS1D();
        $barcodeHeight = (int) $data['type'] === 2 ? 14 : ((int) $data['type'] === 3 ? 27 : 28);
        $barcodeHtml = $barcode->getBarcodeSVG(
            (string) ($id->bar_code ?: '1'),
            'C128',
            0.9,
            $barcodeHeight,
            'black',
            false,
            true
        );

        return view('user.receive_goods.barcode_pdf', [
            'product' => $id,
            'quantity' => (int) $data['qty'],
            'type' => (int) $data['type'],
            'barcodeHtml' => $barcodeHtml,
            'printedAt' => now()->format('d/m/Y h:i:s A'),
        ]);
    }

    public function change_branch($id)
    {
        $user = User::find(getAuth()->id);
        $user->branch_id = $id;
        $user->save();

        return back();
    }

    public function barcode_not_scan(Request $request)
    {
        $barcode = $request->input('barcode');
        $remark = $request->input('remark');
        $product_id = $request->input('document_id');
        $product = Product::where('id', $product_id)->first();

        if ($product) {
            $product->not_scan_remark = $remark;
            $product->save();
            return response()->json([
                'message' => 'Product remark updated successfully.',
                'product' => $product
            ]);
        } else {
            return response()->json([
                'message' => 'Product not found.',
            ], 404);
        }
    }

    public function barcode_scan_pause($id)
    {
        $product = Product::where('id', $id)->first();
        if ($product) {
            if ($product->scann_pause === 1) {
                $product->scann_pause = null;
            } else {
                $product->scann_pause = 1;
            }

            $product->save();
            return response()->json([
                'message' => 'Barcode scan pause status updated successfully',
            ]);
        } else {
            return response()->json([
                'message' => 'Barcode not found',
            ], 404);
        }
    }


}
